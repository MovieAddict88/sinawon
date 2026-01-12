package com.cinecraze.cache.ui;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.TextView;
import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;
import com.bumptech.glide.Glide;
import com.cinecraze.cache.R;
import com.cinecraze.cache.data.model.ContentWithDetails;
import java.util.ArrayList;
import java.util.List;

/**
 * RecyclerView adapter for displaying content items
 * Handles both grid and list layouts
 */
public class ContentAdapter extends RecyclerView.Adapter<ContentAdapter.ContentViewHolder> {
    
    private List<ContentWithDetails> contentList = new ArrayList<>();
    private OnContentClickListener clickListener;
    
    public interface OnContentClickListener {
        void onContentClick(ContentWithDetails content);
        void onContentLongClick(ContentWithDetails content);
    }
    
    public void setOnContentClickListener(OnContentClickListener listener) {
        this.clickListener = listener;
    }
    
    @NonNull
    @Override
    public ContentViewHolder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View view = LayoutInflater.from(parent.getContext())
                .inflate(R.layout.item_content, parent, false);
        return new ContentViewHolder(view);
    }
    
    @Override
    public void onBindViewHolder(@NonNull ContentViewHolder holder, int position) {
        ContentWithDetails content = contentList.get(position);
        holder.bind(content, clickListener);
    }
    
    @Override
    public int getItemCount() {
        return contentList.size();
    }
    
    /**
     * Update the content list and notify adapter
     */
    public void updateContent(List<ContentWithDetails> newContent) {
        this.contentList.clear();
        this.contentList.addAll(newContent);
        notifyDataSetChanged();
    }
    
    /**
     * Get content item at position
     */
    public ContentWithDetails getContentAt(int position) {
        if (position >= 0 && position < contentList.size()) {
            return contentList.get(position);
        }
        return null;
    }
    
    /**
     * ViewHolder for content items
     */
    static class ContentViewHolder extends RecyclerView.ViewHolder {
        
        private ImageView posterImage;
        private TextView titleText;
        private TextView ratingText;
        private TextView yearText;
        private TextView typeText;
        private View badgeContainer;
        private TextView badgeText;
        
        public ContentViewHolder(@NonNull View itemView) {
            super(itemView);
            
            posterImage = itemView.findViewById(R.id.image_poster);
            titleText = itemView.findViewById(R.id.text_title);
            ratingText = itemView.findViewById(R.id.text_rating);
            yearText = itemView.findViewById(R.id.text_year);
            typeText = itemView.findViewById(R.id.text_type);
            badgeContainer = itemView.findViewById(R.id.container_badge);
            badgeText = itemView.findViewById(R.id.text_badge);
        }
        
        public void bind(ContentWithDetails content, OnContentClickListener listener) {
            if (content == null || content.content == null) {
                return;
            }
            
            // Set title
            titleText.setText(content.content.title);
            
            // Set rating
            if (content.content.rating > 0) {
                ratingText.setText(String.format("★ %.1f", content.content.rating));
                ratingText.setVisibility(View.VISIBLE);
            } else {
                ratingText.setVisibility(View.GONE);
            }
            
            // Set year
            if (content.content.releaseYear > 0) {
                yearText.setText(String.valueOf(content.content.releaseYear));
                yearText.setVisibility(View.VISIBLE);
            } else {
                yearText.setVisibility(View.GONE);
            }
            
            // Set type and badge
            String type = content.content.type;
            typeText.setText(capitalizeFirstLetter(type));
            
            // Set badge based on type
            setBadgeForType(type);
            
            // Load poster image
            if (content.content.posterUrl != null && !content.content.posterUrl.isEmpty()) {
                Glide.with(itemView.getContext())
                    .load(content.content.posterUrl)
                    .placeholder(R.drawable.ic_placeholder)
                    .error(R.drawable.ic_error)
                    .into(posterImage);
            } else {
                posterImage.setImageResource(R.drawable.ic_placeholder);
            }
            
            // Set click listeners
            itemView.setOnClickListener(v -> {
                if (listener != null) {
                    listener.onContentClick(content);
                }
            });
            
            itemView.setOnLongClickListener(v -> {
                if (listener != null) {
                    listener.onContentLongClick(content);
                }
                return true;
            });
        }
        
        private void setBadgeForType(String type) {
            int badgeColor;
            String badgeText;
            
            switch (type != null ? type.toLowerCase() : "") {
                case "movie":
                    badgeColor = itemView.getContext().getColor(R.color.movie_badge);
                    badgeText = "MOVIE";
                    break;
                case "series":
                    badgeColor = itemView.getContext().getColor(R.color.series_badge);
                    badgeText = "SERIES";
                    break;
                case "live":
                    badgeColor = itemView.getContext().getColor(R.color.live_badge);
                    badgeText = "LIVE";
                    break;
                default:
                    badgeColor = itemView.getContext().getColor(R.color.default_badge);
                    badgeText = "CONTENT";
                    break;
            }
            
            badgeContainer.setBackgroundColor(badgeColor);
            this.badgeText.setText(badgeText);
            badgeContainer.setVisibility(View.VISIBLE);
        }
        
        private String capitalizeFirstLetter(String str) {
            if (str == null || str.isEmpty()) {
                return "";
            }
            return str.substring(0, 1).toUpperCase() + str.substring(1).toLowerCase();
        }
    }
}