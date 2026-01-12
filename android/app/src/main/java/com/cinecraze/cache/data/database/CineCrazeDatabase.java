package com.cinecraze.cache.data.database;

import androidx.room.Database;
import androidx.room.Room;
import androidx.room.RoomDatabase;
import androidx.room.TypeConverters;
import androidx.room.migration.Migration;
import androidx.sqlite.db.SupportSQLiteDatabase;
import android.content.Context;

/**
 * Main database class that manages all entities and provides access to DAOs
 * Implements caching logic and database management
 */
@Database(
    entities = {
        ContentEntity.class,
        ServerEntity.class,
        SeasonEntity.class,
        EpisodeEntity.class
    },
    version = 1,
    exportSchema = false
)
@TypeConverters({Converters.class})
public abstract class CineCrazeDatabase extends RoomDatabase {
    
    public abstract ContentDao contentDao();
    public abstract ServerDao serverDao();
    public abstract SeasonDao seasonDao();
    public abstract EpisodeDao episodeDao();
    
    // Database configuration
    private static final String DATABASE_NAME = "cinecraze_database";
    private static volatile CineCrazeDatabase INSTANCE;
    
    /**
     * Get singleton instance of database
     */
    public static CineCrazeDatabase getInstance(Context context) {
        if (INSTANCE == null) {
            synchronized (CineCrazeDatabase.class) {
                if (INSTANCE == null) {
                    INSTANCE = Room.databaseBuilder(
                            context.getApplicationContext(),
                            CineCrazeDatabase.class,
                            DATABASE_NAME
                        )
                        .addCallback(databaseCallback)
                        .fallbackToDestructiveMigration()
                        .build();
                }
            }
        }
        return INSTANCE;
    }
    
    /**
     * Database callback for initialization and maintenance
     */
    private static RoomDatabase.Callback databaseCallback = new RoomDatabase.Callback() {
        @Override
        public void onCreate(SupportSQLiteDatabase db) {
            super.onCreate(db);
            
            // Create indexes for better performance
            db.execSQL("CREATE INDEX IF NOT EXISTS idx_content_type ON content(type)");
            db.execSQL("CREATE INDEX IF NOT EXISTS idx_content_year ON content(releaseYear)");
            db.execSQL("CREATE INDEX IF NOT EXISTS idx_content_rating ON content(rating)");
            db.execSQL("CREATE INDEX IF NOT EXISTS idx_content_title ON content(title)");
            db.execSQL("CREATE INDEX IF NOT EXISTS idx_servers_content ON servers(contentId)");
            db.execSQL("CREATE INDEX IF NOT EXISTS idx_servers_episode ON servers(episodeId)");
            db.execSQL("CREATE INDEX IF NOT EXISTS idx_seasons_content ON seasons(contentId)");
            db.execSQL("CREATE INDEX IF NOT EXISTS idx_episodes_season ON episodes(seasonId)");
        }
        
        @Override
        public void onOpen(SupportSQLiteDatabase db) {
            super.onOpen(db);
            
            // Perform database maintenance on open
            performMaintenance(db);
        }
    };
    
    /**
     * Perform database maintenance operations
     */
    private static void performMaintenance(SupportSQLiteDatabase db) {
        // Clean up old records (older than 30 days)
        long thirtyDaysAgo = System.currentTimeMillis() - (30L * 24 * 60 * 60 * 1000);
        db.execSQL("DELETE FROM content WHERE lastUpdated < " + thirtyDaysAgo);
        db.execSQL("DELETE FROM servers WHERE lastUpdated < " + thirtyDaysAgo);
        db.execSQL("DELETE FROM seasons WHERE lastUpdated < " + thirtyDaysAgo);
        db.execSQL("DELETE FROM episodes WHERE lastUpdated < " + thirtyDaysAgo);
        
        // Optimize database
        db.execSQL("VACUUM");
        db.execSQL("ANALYZE");
    }
    
    /**
     * Clear all data from database
     */
    public void clearAllTables() {
        clearAllTables();
    }
    
    /**
     * Close database connection
     */
    public static void closeDatabase() {
        if (INSTANCE != null) {
            INSTANCE.close();
            INSTANCE = null;
        }
    }
}