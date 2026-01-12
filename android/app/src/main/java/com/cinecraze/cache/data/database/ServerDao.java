package com.cinecraze.cache.data.database;

import androidx.lifecycle.LiveData;
import androidx.room.*;
import java.util.List;

/**
 * Data Access Object for Server operations
 */
@Dao
public interface ServerDao {
    
    @Query("SELECT * FROM servers WHERE contentId = :contentId ORDER BY name")
    LiveData<List<ServerEntity>> getServersByContent(int contentId);
    
    @Query("SELECT * FROM servers WHERE episodeId = :episodeId ORDER BY name")
    LiveData<List<ServerEntity>> getServersByEpisode(int episodeId);
    
    @Query("SELECT * FROM servers WHERE contentId = :contentId AND episodeId IS NULL")
    LiveData<List<ServerEntity>> getContentServers(int contentId);
    
    @Query("SELECT * FROM servers WHERE episodeId = :episodeId")
    LiveData<ServerEntity> getServerByEpisode(int episodeId);
    
    @Query("SELECT * FROM servers WHERE isActive = 1")
    LiveData<List<ServerEntity>> getActiveServers();
    
    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insertServer(ServerEntity server);
    
    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insertAllServers(List<ServerEntity> servers);
    
    @Update
    void updateServer(ServerEntity server);
    
    @Delete
    void deleteServer(ServerEntity server);
    
    @Query("DELETE FROM servers WHERE contentId = :contentId")
    void deleteServersByContent(int contentId);
    
    @Query("DELETE FROM servers WHERE episodeId = :episodeId")
    void deleteServersByEpisode(int episodeId);
    
    @Query("DELETE FROM servers WHERE lastUpdated < :timestamp")
    void deleteOldServers(long timestamp);
    
    @Query("SELECT COUNT(*) FROM servers")
    int getServerCount();
    
    @Query("SELECT COUNT(*) FROM servers WHERE isActive = 1")
    int getActiveServerCount();
}