package com.cinecraze.cache.data.database;

import androidx.room.Entity;
import androidx.room.PrimaryKey;
import java.util.Date;

/**
 * Episode entity for TV series episodes
 */
@Entity(tableName = "episodes")
public class EpisodeEntity {
    @PrimaryKey
    public long id;
    
    public long seasonId; // Foreign key to seasons
    public int episodeNumber;
    public String title;
    public int duration;
    public String description;
    public String thumbnailUrl;
    public Date lastUpdated;
    public boolean isCached;
    
    public EpisodeEntity(long id, long seasonId, int episodeNumber, String title, 
                       int duration, String description, String thumbnailUrl, 
                       Date lastUpdated, boolean isCached) {
        this.id = id;
        this.seasonId = seasonId;
        this.episodeNumber = episodeNumber;
        this.title = title;
        this.duration = duration;
        this.description = description;
        this.thumbnailUrl = thumbnailUrl;
        this.lastUpdated = lastUpdated;
        this.isCached = isCached;
    }
}