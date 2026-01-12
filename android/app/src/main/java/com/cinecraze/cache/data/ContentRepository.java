package com.cinecraze.cache.data;

import androidx.lifecycle.LiveData;
import androidx.lifecycle.Transformations;
import com.cinecraze.cache.data.database.*;
import com.cinecraze.cache.data.model.ContentWithDetails;
import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/**
 * Repository that acts as a single source of truth for data
 * Handles both local cache and network operations
 */
public class ContentRepository {
    
    private static final String TAG = "ContentRepository";
    
    private final ContentDao contentDao;
    private final ServerDao serverDao;
    private final SeasonDao seasonDao;
    private final EpisodeDao episodeDao;
    private final CacheService cacheService;
    private final ExecutorService executorService;
    
    public ContentRepository(Context context) {
        CineCrazeDatabase database = CineCrazeDatabase.getInstance(context);
        this.contentDao = database.contentDao();
        this.serverDao = database.serverDao();
        this.seasonDao = database.seasonDao();
        this.episodeDao = database.episodeDao();
        this.cacheService = new CacheService(context);
        this.executorService = Executors.newCachedThreadPool();
    }
    
    /**
     * Get all content with servers and seasons information
     */
    public LiveData<List<ContentWithDetails>> getAllContent() {
        return Transformations.map(contentDao.getAllContent(), contentEntities -> {
            // Transform content entities to include related data
            List<ContentWithDetails> contentWithDetails = new ArrayList<>();
            
            for (ContentEntity content : contentEntities) {
                List<ServerEntity> servers = getServersSync(content.id, null);
                List<SeasonEntity> seasons = getSeasonsSync(content.id);
                
                ContentWithDetails contentWithDetail = new ContentWithDetails(
                    content, servers, seasons
                );
                contentWithDetails.add(contentWithDetail);
            }
            
            return contentWithDetails;
        });
    }
    
    /**
     * Get content by type (movie, series, live)
     */
    public LiveData<List<ContentWithDetails>> getContentByType(String type) {
        return Transformations.map(contentDao.getContentByType(type), contentEntities -> {
            List<ContentWithDetails> contentWithDetails = new ArrayList<>();
            
            for (ContentEntity content : contentEntities) {
                List<ServerEntity> servers = getServersSync(content.id, null);
                List<SeasonEntity> seasons = getSeasonsSync(content.id);
                
                ContentWithDetails contentWithDetail = new ContentWithDetails(
                    content, servers, seasons
                );
                contentWithDetails.add(contentWithDetail);
            }
            
            return contentWithDetails;
        });
    }
    
    /**
     * Search content by query
     */
    public LiveData<List<ContentWithDetails>> searchContent(String query) {
        if (query == null || query.trim().isEmpty()) {
            return getAllContent();
        }
        
        return Transformations.map(contentDao.searchContent(query), contentEntities -> {
            List<ContentWithDetails> contentWithDetails = new ArrayList<>();
            
            for (ContentEntity content : contentEntities) {
                List<ServerEntity> servers = getServersSync(content.id, null);
                List<SeasonEntity> seasons = getSeasonsSync(content.id);
                
                ContentWithDetails contentWithDetail = new ContentWithDetails(
                    content, servers, seasons
                );
                contentWithDetails.add(contentWithDetail);
            }
            
            return contentWithDetails;
        });
    }
    
    /**
     * Get content by release year
     */
    public LiveData<List<ContentWithDetails>> getContentByYear(int year) {
        return Transformations.map(contentDao.getContentByYear(year), contentEntities -> {
            List<ContentWithDetails> contentWithDetails = new ArrayList<>();
            
            for (ContentEntity content : contentEntities) {
                List<ServerEntity> servers = getServersSync(content.id, null);
                List<SeasonEntity> seasons = getSeasonsSync(content.id);
                
                ContentWithDetails contentWithDetail = new ContentWithDetails(
                    content, servers, seasons
                );
                contentWithDetails.add(contentWithDetail);
            }
            
            return contentWithDetails;
        });
    }
    
    /**
     * Get content by minimum rating
     */
    public LiveData<List<ContentWithDetails>> getContentByMinRating(double minRating) {
        return Transformations.map(contentDao.getContentByMinRating(minRating), contentEntities -> {
            List<ContentWithDetails> contentWithDetails = new ArrayList<>();
            
            for (ContentEntity content : contentEntities) {
                List<ServerEntity> servers = getServersSync(content.id, null);
                List<SeasonEntity> seasons = getSeasonsSync(content.id);
                
                ContentWithDetails contentWithDetail = new ContentWithDetails(
                    content, servers, seasons
                );
                contentWithDetails.add(contentWithDetail);
            }
            
            return contentWithDetails;
        });
    }
    
    /**
     * Get servers for a content item
     */
    public LiveData<List<ServerEntity>> getServersForContent(int contentId) {
        return serverDao.getServersByContent(contentId);
    }
    
    /**
     * Get servers for an episode
     */
    public LiveData<List<ServerEntity>> getServersForEpisode(int episodeId) {
        return serverDao.getServersByEpisode(episodeId);
    }
    
    /**
     * Get seasons for a content item
     */
    public LiveData<List<SeasonEntity>> getSeasonsForContent(int contentId) {
        return seasonDao.getSeasonsByContent(contentId);
    }
    
    /**
     * Get episodes for a season
     */
    public LiveData<List<EpisodeEntity>> getEpisodesForSeason(long seasonId) {
        return episodeDao.getEpisodesBySeason(seasonId);
    }
    
    /**
     * Refresh cache from server
     */
    public void refreshCache(CacheService.CacheUpdateListener listener) {
        cacheService.setCacheUpdateListener(listener);
        cacheService.downloadAndCacheAllContent();
    }
    
    /**
     * Check if cache is stale and needs updating
     */
    public boolean isCacheStale() {
        return cacheService.isCacheStale();
    }
    
    /**
     * Get cache statistics
     */
    public CacheService.CacheStats getCacheStats() {
        return cacheService.getCacheStats();
    }
    
    /**
     * Clear all cached data
     */
    public void clearCache() {
        cacheService.clearCache();
    }
    
    /**
     * Force refresh cache
     */
    public void forceRefreshCache() {
        cacheService.forceRefreshCache();
    }
    
    /**
     * Sync operations to get data immediately (not LiveData)
     */
    private List<ServerEntity> getServersSync(int contentId, Integer episodeId) {
        if (episodeId != null) {
            return serverDao.getServersByEpisode(episodeId).getValue() != null ? 
                serverDao.getServersByEpisode(episodeId).getValue() : List.of();
        } else {
            return serverDao.getServersByContent(contentId).getValue() != null ? 
                serverDao.getServersByContent(contentId).getValue() : List.of();
        }
    }
    
    private List<SeasonEntity> getSeasonsSync(int contentId) {
        return seasonDao.getSeasonsByContent(contentId).getValue() != null ? 
            seasonDao.getSeasonsByContent(contentId).getValue() : List.of();
    }
    
    /**
     * Clean up resources
     */
    public void shutdown() {
        cacheService.shutdown();
        if (!executorService.isShutdown()) {
            executorService.shutdown();
        }
    }
}