package com.cinecraze.cache.data.database;

import androidx.room.Entity;
import androidx.room.PrimaryKey;
import java.util.Date;

/**
 * Season entity for TV series
 */
@Entity(tableName = "seasons")
public class SeasonEntity {
    @PrimaryKey
    public long id;
    
    public int contentId; // Foreign key to content
    public int seasonNumber;
    public String title;
    public String posterUrl;
    public Date lastUpdated;
    public boolean isCached;
    
    public SeasonEntity(long id, int contentId, int seasonNumber, String title, 
                      String posterUrl, Date lastUpdated, boolean isCached) {
        this.id = id;
        this.contentId = contentId;
        this.seasonNumber = seasonNumber;
        this.title = title;
        this.posterUrl = posterUrl;
        this.lastUpdated = lastUpdated;
        this.isCached = isCached;
    }
}