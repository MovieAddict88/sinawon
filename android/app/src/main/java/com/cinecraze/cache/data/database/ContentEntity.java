package com.cinecraze.cache.data.database;

import androidx.room.Entity;
import androidx.room.PrimaryKey;
import androidx.room.TypeConverters;
import java.util.Date;
import java.util.List;

/**
 * Content entity representing movies, series, and live TV content
 * Matches the API structure from api.php
 */
@Entity(tableName = "content")
public class ContentEntity {
    @PrimaryKey
    public int id;
    
    public String title;
    public String description;
    public String posterUrl;
    public String thumbnailUrl;
    public double rating;
    public int duration;
    public int releaseYear;
    public String parentalRating;
    public String type; // movie, series, live
    public String trailerUrl;
    public String trailerType;
    public Date lastUpdated;
    public boolean isCached;
    
    public ContentEntity(int id, String title, String description, String posterUrl, 
                        String thumbnailUrl, double rating, int duration, int releaseYear,
                        String parentalRating, String type, String trailerUrl, 
                        String trailerType, Date lastUpdated, boolean isCached) {
        this.id = id;
        this.title = title;
        this.description = description;
        this.posterUrl = posterUrl;
        this.thumbnailUrl = thumbnailUrl;
        this.rating = rating;
        this.duration = duration;
        this.releaseYear = releaseYear;
        this.parentalRating = parentalRating;
        this.type = type;
        this.trailerUrl = trailerUrl;
        this.trailerType = trailerType;
        this.lastUpdated = lastUpdated;
        this.isCached = isCached;
    }
}