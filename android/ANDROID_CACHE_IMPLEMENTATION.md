# CineCraze Android App - Local Storage Cache Implementation

## Overview

This Android application implements a robust offline-first architecture with local SQLite database caching for the CineCraze streaming platform. The app downloads and stores server data locally, allowing users to browse content even when offline.

## Key Features

### 📱 Offline-First Architecture
- **Local SQLite Database**: All content cached in app's internal storage
- **Automatic Background Sync**: Updates cache when internet is available
- **Offline Indicator**: Clear visual feedback when browsing cached content
- **No External Storage Required**: Uses internal app storage only

### 🚀 Performance Optimizations
- **LiveData + ViewModel**: Reactive UI updates
- **Repository Pattern**: Single source of truth for data
- **Efficient Queries**: Indexed database with optimized SQL queries
- **Image Caching**: Glide for efficient image loading and caching
- **Background Processing**: Async operations with ExecutorService

### 🔄 Smart Cache Management
- **TTL (Time To Live)**: 24-hour cache expiry with background refresh
- **Progressive Loading**: Shows cached content immediately while updating
- **Error Handling**: Graceful fallbacks when network fails
- **Cache Statistics**: Real-time cache status and statistics

## Architecture Components

### 1. Data Layer (`data/`)

#### Database Entities
- **ContentEntity**: Movies, series, live TV content
- **ServerEntity**: Streaming servers with DRM information
- **SeasonEntity**: TV series seasons
- **EpisodeEntity**: Individual episodes

#### Data Access Objects (DAOs)
- **ContentDao**: CRUD operations for content
- **ServerDao**: Server management operations
- **SeasonDao**: Season data operations
- **EpisodeDao**: Episode data operations

#### Cache Service
- **CacheService**: Downloads data from PHP API and stores locally
- **Background sync**: Updates cache when network available
- **Progress tracking**: Real-time download progress updates
- **Error handling**: Comprehensive error management

### 2. Network Layer (`network/`)

#### API Service
- **ApiService**: Retrofit interface for PHP backend
- **Response Models**: Maps PHP API responses to Android objects
- **Error Handling**: Network error management and retry logic

#### Network Monitor
- **NetworkMonitor**: Real-time network connectivity monitoring
- **LiveData**: Reactive network state updates
- **Battery Optimization**: Efficient monitoring with minimal battery impact

### 3. UI Layer (`ui/`)

#### ViewModel
- **MainViewModel**: Manages UI state and data operations
- **Reactive Updates**: LiveData for UI components
- **Search & Filter**: Client-side search and filtering

#### Activity & Adapter
- **MainActivity**: Main browsing interface
- **ContentAdapter**: RecyclerView adapter for content display
- **Grid Layout**: Efficient card-based content display

## Storage Location

### Internal Storage Path
```
/data/data/com.cinecraze.cache/databases/cinecraze_database
/data/data/com.cinecraze.cache/databases/cinecraze_database-shm
/data/data/com.cinecraze.cache/databases/cinecraze_database-wal
```

### Data Structure
The local database mirrors the PHP API structure:
- **Content Table**: Main content metadata
- **Servers Table**: Streaming server configurations
- **Seasons Table**: TV series seasons
- **Episodes Table**: Individual episodes
- **Cross-references**: Foreign keys for relationships

## Cache Management Strategy

### Initial Load
1. **App Launch**: Check for existing cache
2. **No Cache**: Download all content from API
3. **Stale Cache**: Background refresh while showing cached data
4. **Fresh Cache**: Show immediately, refresh in background

### Background Sync
- **Network Detection**: Automatic sync when online
- **Battery Optimization**: Respects Android Doze mode
- **Progressive Updates**: Update content incrementally
- **Conflict Resolution**: Handle API changes gracefully

### Cache Invalidation
- **Time-based**: 24-hour TTL for cached content
- **Size Management**: Automatic cleanup of old data
- **Manual Clear**: User-initiated cache clearing
- **Force Refresh**: Manual cache updates

## API Integration

### PHP Backend Endpoints
```php
// Main content endpoint
api.php?action=get_all_content

// Enhanced endpoints for Android
api.php?action=get_content&type=movie
api.php?action=get_servers&content_id=123
api.php?action=search&query=action
```

### Data Mapping
The app maps PHP API responses to local entities:
```json
{
  "Categories": [
    {
      "MainCategory": "Movies",
      "Entries": [
        {
          "Title": "Movie Title",
          "Description": "Movie description",
          "Poster": "poster_url",
          "Servers": [...],
          "Seasons": [...]
        }
      ]
    }
  ]
}
```

## User Experience Features

### Visual Indicators
- **Cache Status Bar**: Real-time cache information
- **Offline Banner**: Clear offline state indication
- **Loading States**: Smooth loading animations
- **Empty States**: Helpful empty state messages

### Interaction Features
- **Swipe to Refresh**: Manual cache updates
- **Search**: Instant content search
- **Filter**: Content type filtering
- **Grid/List Toggle**: Multiple view modes

### Error Handling
- **Network Errors**: Graceful offline fallback
- **API Errors**: User-friendly error messages
- **Cache Errors**: Automatic cache repair
- **Storage Errors**: Smart storage management

## Performance Metrics

### Expected Performance
- **Cold Start**: < 2 seconds with cached data
- **Warm Start**: < 1 second with fresh cache
- **Network Sync**: 30-60 seconds for full update
- **Search Response**: < 100ms local search
- **Database Size**: ~50-100MB for typical content library

### Battery Optimization
- **Background Sync**: Minimal battery impact
- **Efficient Queries**: Optimized database operations
- **Image Caching**: Reduced network usage
- **Smart Updates**: Only when necessary

## Security Considerations

### Data Protection
- **Internal Storage**: Secure app-private storage
- **No Root Access**: Protected from external access
- **Data Encryption**: SQLite encryption for sensitive data
- **Network Security**: HTTPS for all API calls

### Privacy
- **Local Only**: No user data sent to external servers
- **Minimal Permissions**: Only necessary permissions
- **Data Retention**: Configurable data retention policies
- **User Control**: Clear cache and privacy controls

## Future Enhancements

### Planned Features
- **User Preferences**: Personalized caching
- **Offline Downloads**: Selected content for offline viewing
- **Sync Settings**: Customizable sync intervals
- **Advanced Search**: More sophisticated search options
- **Analytics**: Cache performance metrics

### Scalability
- **Content Pagination**: Handle large content libraries
- **Incremental Updates**: Delta synchronization
- **Compression**: Efficient data storage
- **Multi-User**: Support for multiple user profiles

## Installation & Setup

### Prerequisites
- Android Studio Arctic Fox or later
- Android SDK 21+ (Android 5.0)
- PHP backend with API endpoints

### Build Instructions
1. Clone the project
2. Update API_BASE_URL in ApiService
3. Build and install on device
4. Grant internet permission
5. Launch app and wait for initial sync

### Configuration
- **Server URL**: Configure in ApiService.java
- **Cache Duration**: Adjust CACHE_EXPIRY_TIME
- **Sync Interval**: Customize background sync
- **Database Version**: Update for schema changes

## Monitoring & Debugging

### Log Categories
- `CacheService`: Cache operations
- `NetworkMonitor`: Network state changes
- `ContentRepository`: Data operations
- `MainViewModel`: UI state management

### Debug Features
- **Cache Stats**: Real-time database statistics
- **Network Status**: Connection monitoring
- **Performance Metrics**: Operation timing
- **Error Logging**: Comprehensive error tracking

This implementation provides a robust, efficient, and user-friendly offline experience for the CineCraze Android app while maintaining excellent performance and battery life.