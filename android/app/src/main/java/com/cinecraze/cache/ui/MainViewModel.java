package com.cinecraze.cache.ui;

import androidx.lifecycle.LiveData;
import androidx.lifecycle.MutableLiveData;
import androidx.lifecycle.ViewModel;
import androidx.lifecycle.ViewModelProvider;
import androidx.lifecycle.ViewModelStoreOwner;
import android.app.Application;
import android.util.Log;
import com.cinecraze.cache.data.ContentRepository;
import com.cinecraze.cache.data.CacheService;
import com.cinecraze.cache.data.model.ContentWithDetails;
import com.cinecraze.cache.utils.NetworkMonitor;
import java.util.List;

/**
 * ViewModel for the main UI
 * Handles UI state management and data operations
 */
public class MainViewModel extends ViewModel {
    
    private static final String TAG = "MainViewModel";
    
    private final ContentRepository repository;
    private final NetworkMonitor networkMonitor;
    
    private final MutableLiveData<List<ContentRepository.ContentWithDetails>> allContent = new MutableLiveData<>();
    private final MutableLiveData<List<ContentRepository.ContentWithDetails>> filteredContent = new MutableLiveData<>();
    private final MutableLiveData<Boolean> isLoading = new MutableLiveData<>();
    private final MutableLiveData<Boolean> isOnline = new MutableLiveData<>();
    private final MutableLiveData<String> errorMessage = new MutableLiveData<>();
    private final MutableLiveData<CacheService.CacheStats> cacheStats = new MutableLiveData<>();
    
    private String currentFilter = "";
    private String currentQuery = "";
    
    public MainViewModel(Application application) {
        super();
        
        this.repository = new ContentRepository(application);
        this.networkMonitor = new NetworkMonitor(application);
        
        // Start network monitoring
        networkMonitor.startMonitoring();
        networkMonitor.getNetworkState().observeForever(isOnline::setValue);
        
        // Load initial data
        loadInitialData();
    }
    
    /**
     * Load initial data and check cache status
     */
    private void loadInitialData() {
        isLoading.setValue(true);
        
        // Check if we need to refresh cache
        if (repository.isCacheStale() && isOnline.getValue() == Boolean.TRUE) {
            refreshCache();
        } else {
            loadCachedData();
        }
    }
    
    /**
     * Load data from local cache
     */
    private void loadCachedData() {
        try {
            LiveData<List<ContentRepository.ContentWithDetails>> contentData = repository.getAllContent();
            contentData.observeForever(data -> {
                allContent.setValue(data);
                applyFilters();
                isLoading.setValue(false);
            });
            
            // Update cache stats
            cacheStats.setValue(repository.getCacheStats());
            
        } catch (Exception e) {
            Log.e(TAG, "Error loading cached data", e);
            errorMessage.setValue("Failed to load cached data");
            isLoading.setValue(false);
        }
    }
    
    /**
     * Refresh cache from server
     */
    public void refreshCache() {
        if (isOnline.getValue() != Boolean.TRUE) {
            errorMessage.setValue("No internet connection");
            loadCachedData(); // Fallback to cached data
            return;
        }
        
        isLoading.setValue(true);
        errorMessage.setValue(null);
        
        repository.refreshCache(new CacheService.CacheUpdateListener() {
            @Override
            public void onCacheUpdateStarted() {
                Log.i(TAG, "Cache update started");
            }
            
            @Override
            public void onCacheUpdateProgress(int progress, int total) {
                Log.i(TAG, String.format("Cache update progress: %d%%", progress));
                // You can update a progress LiveData here if needed
            }
            
            @Override
            public void onCacheUpdateCompleted(boolean success, String message) {
                Log.i(TAG, "Cache update completed: " + message);
                
                if (success) {
                    loadCachedData(); // Reload data from updated cache
                } else {
                    errorMessage.setValue("Failed to update content: " + message);
                    isLoading.setValue(false);
                }
            }
            
            @Override
            public void onCacheUpdateError(String error) {
                Log.e(TAG, "Cache update error: " + error);
                errorMessage.setValue("Update failed: " + error);
                isLoading.setValue(false);
                loadCachedData(); // Fallback to cached data
            }
        });
    }
    
    /**
     * Search content by query
     */
    public void searchContent(String query) {
        this.currentQuery = query != null ? query.trim() : "";
        applyFilters();
    }
    
    /**
     * Filter content by type
     */
    public void filterByType(String filter) {
        this.currentFilter = filter != null ? filter : "";
        applyFilters();
    }
    
    /**
     * Apply current filters to content
     */
    private void applyFilters() {
        LiveData<List<ContentRepository.ContentWithDetails>> sourceData;
        
        // Choose source based on search query
        if (!currentQuery.isEmpty()) {
            sourceData = repository.searchContent(currentQuery);
        } else if (!currentFilter.isEmpty()) {
            sourceData = repository.getContentByType(currentFilter);
        } else {
            sourceData = repository.getAllContent();
        }
        
        sourceData.observeForever(data -> {
            if (data != null) {
                filteredContent.setValue(data);
            }
        });
    }
    
    /**
     * Clear cache
     */
    public void clearCache() {
        repository.clearCache();
        loadCachedData(); // Reload empty state
    }
    
    /**
     * Force refresh cache
     */
    public void forceRefreshCache() {
        repository.forceRefreshCache();
    }
    
    // Getters for LiveData
    public LiveData<List<ContentRepository.ContentWithDetails>> getAllContent() {
        return allContent;
    }
    
    public LiveData<List<ContentRepository.ContentWithDetails>> getFilteredContent() {
        return filteredContent;
    }
    
    public LiveData<Boolean> getIsLoading() {
        return isLoading;
    }
    
    public LiveData<Boolean> getIsOnline() {
        return isOnline;
    }
    
    public LiveData<String> getErrorMessage() {
        return errorMessage;
    }
    
    public LiveData<CacheService.CacheStats> getCacheStats() {
        return cacheStats;
    }
    
    /**
     * Check if app should show offline indicator
     */
    public boolean shouldShowOfflineIndicator() {
        return Boolean.FALSE.equals(isOnline.getValue()) && 
               (allContent.getValue() == null || allContent.getValue().isEmpty());
    }
    
    /**
     * Get human-readable cache status
     */
    public String getCacheStatusText() {
        CacheService.CacheStats stats = cacheStats.getValue();
        if (stats == null) {
            return "Loading...";
        }
        
        if (!stats.isAvailable) {
            return "Updating...";
        }
        
        if (stats.contentCount == 0) {
            return "No content cached";
        }
        
        return String.format("%d items cached", stats.contentCount);
    }
    
    @Override
    protected void onCleared() {
        super.onCleared();
        networkMonitor.stopMonitoring();
        repository.shutdown();
    }
    
    /**
     * Factory for creating MainViewModel with application context
     */
    public static class Factory implements ViewModelProvider.Factory {
        private final Application application;
        
        public Factory(Application application) {
            this.application = application;
        }
        
        @Override
        public <T extends ViewModel> T create(Class<T> modelClass) {
            if (modelClass.isAssignableFrom(MainViewModel.class)) {
                return (T) new MainViewModel(application);
            }
            throw new IllegalArgumentException("Unknown ViewModel class");
        }
    }
}