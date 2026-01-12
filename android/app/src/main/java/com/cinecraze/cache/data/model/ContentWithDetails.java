package com.cinecraze.cache.data.model;

import com.cinecraze.cache.data.database.*;
import java.util.List;

/**
 * Data class that combines content with its related data
 */
public class ContentWithDetails {
    public final ContentEntity content;
    public final List<ServerEntity> servers;
    public final List<SeasonEntity> seasons;
    
    public ContentWithDetails(ContentEntity content, List<ServerEntity> servers, 
                            List<SeasonEntity> seasons) {
        this.content = content;
        this.servers = servers;
        this.seasons = seasons;
    }
}