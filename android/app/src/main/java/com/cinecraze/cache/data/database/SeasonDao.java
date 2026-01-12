package com.cinecraze.cache.data.database;

import androidx.lifecycle.LiveData;
import androidx.room.*;
import java.util.List;

/**
 * Data Access Object for Season operations
 */
@Dao
public interface SeasonDao {
    
    @Query("SELECT * FROM seasons WHERE contentId = :contentId ORDER BY seasonNumber")
    LiveData<List<SeasonEntity>> getSeasonsByContent(int contentId);
    
    @Query("SELECT * FROM seasons WHERE contentId = :contentId AND seasonNumber = :seasonNumber")
    LiveData<SeasonEntity> getSeason(int contentId, int seasonNumber);
    
    @Query("SELECT * FROM seasons WHERE id = :seasonId")
    LiveData<SeasonEntity> getSeasonById(long seasonId);
    
    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insertSeason(SeasonEntity season);
    
    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insertAllSeasons(List<SeasonEntity> seasons);
    
    @Update
    void updateSeason(SeasonEntity season);
    
    @Delete
    void deleteSeason(SeasonEntity season);
    
    @Query("DELETE FROM seasons WHERE contentId = :contentId")
    void deleteSeasonsByContent(int contentId);
    
    @Query("DELETE FROM seasons WHERE lastUpdated < :timestamp")
    void deleteOldSeasons(long timestamp);
    
    @Query("SELECT COUNT(*) FROM seasons")
    int getSeasonCount();
    
    @Query("SELECT COUNT(*) FROM seasons WHERE isCached = 1")
    int getCachedSeasonCount();
}