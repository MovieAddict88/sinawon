package com.cinecraze.cache.data.database;

import androidx.lifecycle.LiveData;
import androidx.room.*;
import java.util.List;

/**
 * Data Access Object for Episode operations
 */
@Dao
public interface EpisodeDao {
    
    @Query("SELECT * FROM episodes WHERE seasonId = :seasonId ORDER BY episodeNumber")
    LiveData<List<EpisodeEntity>> getEpisodesBySeason(long seasonId);
    
    @Query("SELECT * FROM episodes WHERE seasonId = :seasonId AND episodeNumber = :episodeNumber")
    LiveData<EpisodeEntity> getEpisode(long seasonId, int episodeNumber);
    
    @Query("SELECT * FROM episodes WHERE id = :episodeId")
    LiveData<EpisodeEntity> getEpisodeById(long episodeId);
    
    @Query("SELECT * FROM episodes WHERE seasonId = :seasonId ORDER BY episodeNumber")
    List<EpisodeEntity> getEpisodesBySeasonSync(long seasonId);
    
    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insertEpisode(EpisodeEntity episode);
    
    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insertAllEpisodes(List<EpisodeEntity> episodes);
    
    @Update
    void updateEpisode(EpisodeEntity episode);
    
    @Delete
    void deleteEpisode(EpisodeEntity episode);
    
    @Query("DELETE FROM episodes WHERE seasonId = :seasonId")
    void deleteEpisodesBySeason(long seasonId);
    
    @Query("DELETE FROM episodes WHERE lastUpdated < :timestamp")
    void deleteOldEpisodes(long timestamp);
    
    @Query("SELECT COUNT(*) FROM episodes")
    int getEpisodeCount();
    
    @Query("SELECT COUNT(*) FROM episodes WHERE isCached = 1")
    int getCachedEpisodeCount();
}