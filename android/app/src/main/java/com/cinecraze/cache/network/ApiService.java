package com.cinecraze.cache.network;

import com.google.gson.Gson;
import com.google.gson.GsonBuilder;
import java.util.List;
import retrofit2.Call;
import retrofit2.Retrofit;
import retrofit2.converter.gson.GsonConverterFactory;
import retrofit2.http.GET;

/**
 * API service interface for communicating with PHP backend
 * Defines all network endpoints for content and server data
 */
public interface ApiService {
    
    // Base URL should be configured based on your server
    String BASE_URL = "https://your-server-domain.com/";
    
    /**
     * Get all content from API
     * Maps to the get_all_content action in api.php
     */
    @GET("api.php?action=get_all_content")
    Call<ApiResponse> getAllContent();
    
    /**
     * Model classes for API responses
     */
    class ApiResponse {
        public List<Category> Categories;
        
        public static class Category {
            public String MainCategory;
            public List<Object> SubCategories;
            public List<ContentItem> Entries;
        }
        
        public static class ContentItem {
            public String Title;
            public String Description;
            public String Poster;
            public String Thumbnail;
            public double Rating;
            public int Duration;
            public int Year;
            public String parentalRating;
            public Trailer Trailer;
            public List<Server> Servers;
            public List<Season> Seasons;
        }
        
        public static class Trailer {
            public String url;
            public String type;
        }
        
        public static class Server {
            public String name;
            public String url;
            public boolean drm;
            public String license;
        }
        
        public static class Season {
            public int Season;
            public String SeasonPoster;
            public List<Episode> Episodes;
        }
        
        public static class Episode {
            public int Episode;
            public String Title;
            public int Duration;
            public String Description;
            public String Thumbnail;
            public List<Server> Servers;
        }
    }
    
    /**
     * Create Retrofit instance with Gson converter
     */
    static ApiService create() {
        Gson gson = new GsonBuilder()
                .setLenient()
                .create();
        
        Retrofit retrofit = new Retrofit.Builder()
                .baseUrl(BASE_URL)
                .addConverterFactory(GsonConverterFactory.create(gson))
                .build();
        
        return retrofit.create(ApiService.class);
    }
}