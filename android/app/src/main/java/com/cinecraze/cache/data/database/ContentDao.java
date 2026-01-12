package com.cinecraze.cache.data.database;

import androidx.lifecycle.LiveData;
import androidx.room.*;
import java.util.List;

/**
 * Data Access Object for Content operations
 */
@Dao
public interface ContentDao {
    
    @Query("SELECT * FROM content ORDER BY type, title")
    LiveData<List<ContentEntity>> getAllContent();
    
    @Query("SELECT * FROM content WHERE type = :type ORDER BY title")
    LiveData<List<ContentEntity>> getContentByType(String type);
    
    @Query("SELECT * FROM content WHERE id = :id")
    LiveData<ContentEntity> getContentById(int id);
    
    @Query("SELECT * FROM content WHERE title LIKE '%' || :query || '%' OR description LIKE '%' || :query || '%'")
    LiveData<List<ContentEntity>> searchContent(String query);
    
    @Query("SELECT * FROM content WHERE releaseYear = :year ORDER BY title")
    LiveData<List<ContentEntity>> getContentByYear(int year);
    
    @Query("SELECT * FROM content WHERE rating >= :minRating ORDER BY rating DESC")
    LiveData<List<ContentEntity>> getContentByMinRating(double minRating);
    
    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insertContent(ContentEntity content);
    
    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insertAllContent(List<ContentEntity> contentList);
    
    @Update
    void updateContent(ContentEntity content);
    
    @Delete
    void deleteContent(ContentEntity content);
    
    @Query("DELETE FROM content WHERE lastUpdated < :timestamp")
    void deleteOldContent(long timestamp);
    
    @Query("DELETE FROM content WHERE isCached = 0")
    void deleteUncachedContent();
    
    @Query("SELECT COUNT(*) FROM content")
    int getContentCount();
    
    @Query("SELECT COUNT(*) FROM content WHERE isCached = 1")
    int getCachedContentCount();
}