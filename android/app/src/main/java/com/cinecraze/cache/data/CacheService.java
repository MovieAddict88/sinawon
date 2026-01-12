package com.cinecraze.cache.data;

import android.content.Context;
import android.util.Log;
import com.cinecraze.cache.data.database.*;
import com.cinecraze.cache.network.ApiService;
import java.util.Date;
import java.util.List;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import retrofit2.Call;
import retrofit2.Response;

/**
 * Cache service that manages downloading and storing content data locally
 * Handles background sync, cache invalidation, and offline functionality
 */
public class CacheService {
    
    private static final String TAG = "CacheService";
    private static final long CACHE_EXPIRY_TIME = 24 * 60 * 60 * 1000; // 24 hours
    
    private final Context context;
    private final CineCrazeDatabase database;
    private final ApiService apiService;
    private final ExecutorService executorService;
    
    private boolean isSyncing = false;
    
    public interface CacheUpdateListener {
        void onCacheUpdateStarted();
        void onCacheUpdateProgress(int progress, int total);
        void onCacheUpdateCompleted(boolean success, String message);
        void onCacheUpdateError(String error);
    }
    
    private CacheUpdateListener cacheUpdateListener;
    
    public CacheService(Context context) {
        this.context = context.getApplicationContext();
        this.database = CineCrazeDatabase.getInstance(context);
        this.apiService = ApiService.create();
        this.executorService = Executors.newCachedThreadPool();
    }
    
    /**
     * Set listener for cache update events
     */
    public void setCacheUpdateListener(CacheUpdateListener listener) {
        this.cacheUpdateListener = listener;
    }
    
    /**
     * Download and cache all content from API
     * This is the main method for populating the local database
     */
    public void downloadAndCacheAllContent() {
        if (isSyncing) {
            Log.w(TAG, "Cache sync already in progress");
            return;
        }
        
        isSyncing = true;
        
        executorService.execute(() -> {
            try {
                if (cacheUpdateListener != null) {
                    cacheUpdateListener.onCacheUpdateStarted();
                }
                
                // Make API call to get all content
                Call<ApiService.ApiResponse> call = apiService.getAllContent();
                Response<ApiService.ApiResponse> response = call.execute();
                
                if (!response.isSuccessful() || response.body() == null) {
                    String error = "API request failed: " + response.code();
                    Log.e(TAG, error);
                    if (cacheUpdateListener != null) {
                        cacheUpdateListener.onCacheUpdateError(error);
                    }
                    isSyncing = false;
                    return;
                }
                
                ApiService.ApiResponse apiResponse = response.body();
                List<ApiService.Category> categories = apiResponse.Categories;
                
                if (categories == null || categories.isEmpty()) {
                    String error = "No content received from API";
                    Log.w(TAG, error);
                    if (cacheUpdateListener != null) {
                        cacheUpdateListener.onCacheUpdateError(error);
                    }
                    isSyncing = false;
                    return;
                }
                
                int totalItems = countTotalItems(categories);
                int processedItems = 0;
                
                // Clear existing data
                clearExistingData();
                
                // Process each category
                for (ApiService.Category category : categories) {
                    if (category.Entries == null) continue;
                    
                    for (ApiService.ContentItem contentItem : category.Entries) {
                        try {
                            // Convert API content to database entity
                            ContentEntity contentEntity = convertToContentEntity(contentItem);
                            database.contentDao().insertContent(contentEntity);
                            
                            // Cache servers for this content
                            if (contentItem.Servers != null) {
                                List<ServerEntity> servers = convertToServerEntities(contentItem.Servers, contentEntity.id, null);
                                for (ServerEntity server : servers) {
                                    database.serverDao().insertServer(server);
                                }
                            }
                            
                            // Cache seasons and episodes for series
                            if (contentItem.Seasons != null) {
                                cacheSeasonsAndEpisodes(contentItem.Seasons, contentEntity.id);
                            }
                            
                            processedItems++;
                            int progress = (processedItems * 100) / totalItems;
                            
                            if (cacheUpdateListener != null) {
                                cacheUpdateListener.onCacheUpdateProgress(progress, totalItems);
                            }
                            
                        } catch (Exception e) {
                            Log.e(TAG, "Error processing content item: " + contentItem.Title, e);
                        }
                    }
                }
                
                Log.i(TAG, "Cache sync completed successfully");
                if (cacheUpdateListener != null) {
                    cacheUpdateListener.onCacheUpdateCompleted(true, "Cache updated successfully");
                }
                
            } catch (Exception e) {
                String error = "Cache sync failed: " + e.getMessage();
                Log.e(TAG, error, e);
                if (cacheUpdateListener != null) {
                    cacheUpdateListener.onCacheUpdateError(error);
                }
            } finally {
                isSyncing = false;
            }
        });
    }
    
    /**
     * Check if cache is stale and needs updating
     */
    public boolean isCacheStale() {
        try {
            int contentCount = database.contentDao().getContentCount();
            if (contentCount == 0) {
                return true; // No data cached
            }
            
            // Check if most recent content is older than expiry time
            // This is a simplified check - you might want to store a lastUpdated timestamp
            return false; // Implement proper staleness check
            
        } catch (Exception e) {
            Log.e(TAG, "Error checking cache staleness", e);
            return true;
        }
    }
    
    /**
     * Get cache statistics
     */
    public CacheStats getCacheStats() {
        try {
            int contentCount = database.contentDao().getContentCount();
            int cachedContentCount = database.contentDao().getCachedContentCount();
            int serverCount = database.serverDao().getServerCount();
            int seasonCount = database.seasonDao().getSeasonCount();
            int episodeCount = database.episodeDao().getEpisodeCount();
            
            return new CacheStats(contentCount, cachedContentCount, serverCount, 
                                seasonCount, episodeCount, !isSyncing);
        } catch (Exception e) {
            Log.e(TAG, "Error getting cache stats", e);
            return new CacheStats(0, 0, 0, 0, 0, !isSyncing);
        }
    }
    
    /**
     * Clear all cached data
     */
    public void clearCache() {
        executorService.execute(() -> {
            clearExistingData();
            Log.i(TAG, "Cache cleared");
        });
    }
    
    /**
     * Force refresh cache (ignoring staleness check)
     */
    public void forceRefreshCache() {
        downloadAndCacheAllContent();
    }
    
    private void clearExistingData() {
        database.clearAllTables();
    }
    
    private int countTotalItems(List<ApiService.Category> categories) {
        int count = 0;
        for (ApiService.Category category : categories) {
            if (category.Entries != null) {
                count += category.Entries.size();
            }
        }
        return count;
    }
    
    private ContentEntity convertToContentEntity(ApiService.ContentItem item) {
        return new ContentEntity(
            // Generate a unique ID based on title hash for simplicity
            // In production, you'd want proper ID mapping
            Math.abs(item.Title.hashCode()),
            item.Title,
            item.Description,
            item.Poster,
            item.Thumbnail,
            item.Rating,
            item.Duration,
            item.Year,
            item.parentalRating,
            determineContentType(item),
            item.Trailer != null ? item.Trailer.url : null,
            item.Trailer != null ? item.Trailer.type : null,
            new Date(),
            true
        );
    }
    
    private String determineContentType(ApiService.ContentItem item) {
        // Determine type based on content structure
        if (item.Seasons != null && !item.Seasons.isEmpty()) {
            return "series";
        } else if (item.Servers != null && !item.Servers.isEmpty()) {
            return "movie"; // or live, you'd need additional logic
        }
        return "movie";
    }
    
    private List<ServerEntity> convertToServerEntities(List<ApiService.Server> servers, 
                                                      int contentId, Integer episodeId) {
        // Convert API server objects to database entities
        // Implementation depends on your server structure
        return List.of(); // Placeholder
    }
    
    private void cacheSeasonsAndEpisodes(List<ApiService.Season> seasons, int contentId) {
        // Convert seasons and episodes to database entities
        // Implementation depends on your specific data structure
    }
    
    /**
     * Data class for cache statistics
     */
    public static class CacheStats {
        public final int contentCount;
        public final int cachedContentCount;
        public final int serverCount;
        public final int seasonCount;
        public final int episodeCount;
        public final boolean isAvailable;
        
        public CacheStats(int contentCount, int cachedContentCount, int serverCount,
                        int seasonCount, int episodeCount, boolean isAvailable) {
            this.contentCount = contentCount;
            this.cachedContentCount = cachedContentCount;
            this.serverCount = serverCount;
            this.seasonCount = seasonCount;
            this.episodeCount = episodeCount;
            this.isAvailable = isAvailable;
        }
    }
    
    /**
     * Clean up resources
     */
    public void shutdown() {
        if (!executorService.isShutdown()) {
            executorService.shutdown();
        }
        CineCrazeDatabase.closeDatabase();
    }
}