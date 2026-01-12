package com.cinecraze.cache.utils;

import android.content.Context;
import android.net.ConnectivityManager;
import android.net.Network;
import android.net.NetworkCapabilities;
import android.net.NetworkRequest;
import android.os.Build;
import androidx.annotation.NonNull;
import androidx.lifecycle.MutableLiveData;
import java.util.Set;
import java.util.concurrent.CopyOnWriteArraySet;

/**
 * Monitors network connectivity status
 * Provides LiveData for observing network state changes
 */
public class NetworkMonitor {
    
    private static final String TAG = "NetworkMonitor";
    
    private final Context context;
    private final ConnectivityManager connectivityManager;
    private final MutableLiveData<Boolean> isOnline = new MutableLiveData<>();
    private final Set<NetworkStateListener> listeners = new CopyOnWriteArraySet<>();
    
    private ConnectivityManager.NetworkCallback networkCallback;
    private boolean isMonitoring = false;
    
    public NetworkMonitor(Context context) {
        this.context = context.getApplicationContext();
        this.connectivityManager = (ConnectivityManager) 
            this.context.getSystemService(Context.CONNECTIVITY_SERVICE);
    }
    
    /**
     * Start monitoring network connectivity
     */
    public void startMonitoring() {
        if (isMonitoring) {
            return;
        }
        
        isMonitoring = true;
        
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
            // Use NetworkCallback for Android 7.0+
            networkCallback = new ConnectivityManager.NetworkCallback() {
                @Override
                public void onAvailable(@NonNull Network network) {
                    updateNetworkState(true);
                }
                
                @Override
                public void onLost(@NonNull Network network) {
                    updateNetworkState(false);
                }
                
                @Override
                public void onCapabilitiesChanged(@NonNull Network network, 
                                                @NonNull NetworkCapabilities networkCapabilities) {
                    // Check if we have internet access
                    boolean hasInternet = networkCapabilities.hasCapability(
                        NetworkCapabilities.NET_CAPABILITY_INTERNET);
                    updateNetworkState(hasInternet);
                }
            };
            
            NetworkRequest networkRequest = new NetworkRequest.Builder()
                    .addCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET)
                    .build();
                    
            connectivityManager.registerNetworkCallback(networkRequest, networkCallback);
            
        } else {
            // Fallback for older Android versions
            checkInitialNetworkState();
        }
        
        // Set initial state
        isOnline.setValue(isNetworkAvailable());
    }
    
    /**
     * Stop monitoring network connectivity
     */
    public void stopMonitoring() {
        if (!isMonitoring) {
            return;
        }
        
        isMonitoring = false;
        
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N && networkCallback != null) {
            connectivityManager.unregisterNetworkCallback(networkCallback);
        }
    }
    
    /**
     * Get current online state as LiveData
     */
    public MutableLiveData<Boolean> getNetworkState() {
        return isOnline;
    }
    
    /**
     * Check if currently online (synchronous)
     */
    public boolean isOnline() {
        return isNetworkAvailable();
    }
    
    /**
     * Add network state listener
     */
    public void addNetworkStateListener(NetworkStateListener listener) {
        listeners.add(listener);
    }
    
    /**
     * Remove network state listener
     */
    public void removeNetworkStateListener(NetworkStateListener listener) {
        listeners.remove(listener);
    }
    
    /**
     * Update network state and notify listeners
     */
    private void updateNetworkState(boolean isConnected) {
        isOnline.postValue(isConnected);
        
        for (NetworkStateListener listener : listeners) {
            try {
                listener.onNetworkStateChanged(isConnected);
            } catch (Exception e) {
                // Log error but don't crash
                e.printStackTrace();
            }
        }
    }
    
    /**
     * Check initial network state for older Android versions
     */
    private void checkInitialNetworkState() {
        // This will be called periodically to check network state
        // Implementation depends on your requirements
    }
    
    /**
     * Check if network is available (synchronous check)
     */
    private boolean isNetworkAvailable() {
        try {
            var activeNetwork = connectivityManager.getActiveNetwork();
            if (activeNetwork == null) {
                return false;
            }
            
            var capabilities = connectivityManager.getNetworkCapabilities(activeNetwork);
            return capabilities != null && capabilities.hasCapability(
                NetworkCapabilities.NET_CAPABILITY_INTERNET);
                
        } catch (Exception e) {
            return false;
        }
    }
    
    /**
     * Interface for network state change callbacks
     */
    public interface NetworkStateListener {
        void onNetworkStateChanged(boolean isOnline);
    }
}