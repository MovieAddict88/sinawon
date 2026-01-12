package com.cinecraze.cache.ui;

import android.os.Bundle;
import android.view.Menu;
import android.view.MenuItem;
import android.view.View;
import android.widget.Toast;
import androidx.appcompat.app.AppCompatActivity;
import androidx.appcompat.widget.SearchView;
import androidx.lifecycle.ViewModelProvider;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;
import android.widget.TextView;
import android.widget.ProgressBar;
import android.widget.LinearLayout;
import com.cinecraze.cache.R;
import com.cinecraze.cache.data.CacheService;
import com.cinecraze.cache.data.model.ContentWithDetails;
import java.util.List;

/**
 * Main activity that displays cached content
 * Implements offline-first architecture with local storage
 */
public class MainActivity extends AppCompatActivity {
    
    private static final String TAG = "MainActivity";
    
    private MainViewModel viewModel;
    private ContentAdapter contentAdapter;
    private RecyclerView recyclerView;
    private SwipeRefreshLayout swipeRefreshLayout;
    private ProgressBar progressBar;
    private TextView emptyStateText;
    private TextView cacheStatusText;
    private LinearLayout errorLayout;
    private LinearLayout offlineLayout;
    private SearchView searchView;
    
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);
        
        initializeViews();
        setupRecyclerView();
        setupViewModel();
        observeData();
        setupSwipeRefresh();
    }
    
    private void initializeViews() {
        recyclerView = findViewById(R.id.recyclerView_content);
        swipeRefreshLayout = findViewById(R.id.swipe_refresh);
        progressBar = findViewById(R.id.progress_bar);
        emptyStateText = findViewById(R.id.text_empty_state);
        cacheStatusText = findViewById(R.id.text_cache_status);
        errorLayout = findViewById(R.id.layout_error);
        offlineLayout = findViewById(R.id.layout_offline);
    }
    
    private void setupRecyclerView() {
        contentAdapter = new ContentAdapter();
        recyclerView.setLayoutManager(new GridLayoutManager(this, 2));
        recyclerView.setAdapter(contentAdapter);
    }
    
    private void setupViewModel() {
        MainViewModel.Factory factory = new MainViewModel.Factory(getApplication());
        viewModel = new ViewModelProvider(this, factory).get(MainViewModel.class);
    }
    
    private void observeData() {
        // Observe content data
        viewModel.getFilteredContent().observe(this, this::updateContentList);
        
        // Observe loading state
        viewModel.getIsLoading().observe(this, isLoading -> {
            if (Boolean.TRUE.equals(isLoading)) {
                showLoading();
            } else {
                hideLoading();
            }
        });
        
        // Observe online state
        viewModel.getIsOnline().observe(this, isOnline -> {
            if (Boolean.TRUE.equals(isOnline)) {
                hideOfflineLayout();
            } else {
                showOfflineLayout();
            }
        });
        
        // Observe error messages
        viewModel.getErrorMessage().observe(this, errorMessage -> {
            if (errorMessage != null) {
                showError(errorMessage);
            } else {
                hideError();
            }
        });
        
        // Observe cache stats
        viewModel.getCacheStats().observe(this, cacheStats -> {
            if (cacheStats != null) {
                updateCacheStatus(cacheStats);
            }
        });
    }
    
    private void updateContentList(List<ContentWithDetails> contentList) {
        if (contentList == null || contentList.isEmpty()) {
            showEmptyState();
        } else {
            hideEmptyState();
            contentAdapter.updateContent(contentList);
        }
    }
    
    private void setupSwipeRefresh() {
        swipeRefreshLayout.setOnRefreshListener(() -> {
            // Refresh cache when online, otherwise just reload cached data
            if (Boolean.TRUE.equals(viewModel.getIsOnline().getValue())) {
                viewModel.forceRefreshCache();
            } else {
                swipeRefreshLayout.setRefreshing(false);
                Toast.makeText(this, "No internet connection", Toast.LENGTH_SHORT).show();
            }
        });
    }
    
    private void showLoading() {
        progressBar.setVisibility(View.VISIBLE);
        recyclerView.setVisibility(View.GONE);
    }
    
    private void hideLoading() {
        progressBar.setVisibility(View.GONE);
        swipeRefreshLayout.setRefreshing(false);
        recyclerView.setVisibility(View.VISIBLE);
    }
    
    private void showEmptyState() {
        emptyStateText.setVisibility(View.VISIBLE);
        recyclerView.setVisibility(View.GONE);
    }
    
    private void hideEmptyState() {
        emptyStateText.setVisibility(View.GONE);
    }
    
    private void showError(String message) {
        errorLayout.setVisibility(View.VISIBLE);
        // You might want to show the error message in the error layout
    }
    
    private void hideError() {
        errorLayout.setVisibility(View.GONE);
    }
    
    private void showOfflineLayout() {
        offlineLayout.setVisibility(View.VISIBLE);
    }
    
    private void hideOfflineLayout() {
        offlineLayout.setVisibility(View.GONE);
    }
    
    private void updateCacheStatus(CacheService.CacheStats stats) {
        cacheStatusText.setText(viewModel.getCacheStatusText());
    }
    
    @Override
    public boolean onCreateOptionsMenu(Menu menu) {
        getMenuInflater().inflate(R.menu.main_menu, menu);
        
        MenuItem searchItem = menu.findItem(R.id.action_search);
        searchView = (SearchView) searchItem.getActionView();
        searchView.setOnQueryTextListener(new SearchView.OnQueryTextListener() {
            @Override
            public boolean onQueryTextSubmit(String query) {
                return false;
            }
            
            @Override
            public boolean onQueryTextChange(String newText) {
                viewModel.searchContent(newText);
                return true;
            }
        });
        
        return true;
    }
    
    @Override
    public boolean onOptionsItemSelected(MenuItem item) {
        int id = item.getItemId();
        
        if (id == R.id.action_refresh) {
            if (Boolean.TRUE.equals(viewModel.getIsOnline().getValue())) {
                viewModel.forceRefreshCache();
            } else {
                Toast.makeText(this, "No internet connection", Toast.LENGTH_SHORT).show();
            }
            return true;
        } else if (id == R.id.action_clear_cache) {
            viewModel.clearCache();
            Toast.makeText(this, "Cache cleared", Toast.LENGTH_SHORT).show();
            return true;
        }
        
        return super.onOptionsItemSelected(item);
    }
    
    @Override
    protected void onDestroy() {
        super.onDestroy();
        if (viewModel != null) {
            viewModel.onCleared();
        }
    }
}