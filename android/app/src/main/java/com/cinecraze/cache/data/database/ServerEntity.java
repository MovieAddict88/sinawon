package com.cinecraze.cache.data.database;

import androidx.room.Entity;
import androidx.room.PrimaryKey;
import java.util.Date;

/**
 * Server entity for streaming servers
 * Contains DRM and streaming information
 */
@Entity(tableName = "servers")
public class ServerEntity {
    @PrimaryKey
    public long id;
    
    public int contentId; // Foreign key to content
    public Integer episodeId; // Foreign key to episodes (nullable for content-level servers)
    public String name;
    public String url;
    public boolean drm;
    public String licenseUrl;
    public Date lastUpdated;
    public boolean isActive;
    
    public ServerEntity(long id, int contentId, Integer episodeId, String name, 
                       String url, boolean drm, String licenseUrl, 
                       Date lastUpdated, boolean isActive) {
        this.id = id;
        this.contentId = contentId;
        this.episodeId = episodeId;
        this.name = name;
        this.url = url;
        this.drm = drm;
        this.licenseUrl = licenseUrl;
        this.lastUpdated = lastUpdated;
        this.isActive = isActive;
    }
}