
function openTrailerModal(item) {
    // Check if a modal is already open
    if (document.querySelector('.trailer-modal')) {
        return;
    }

    const trailerUrl = item.trailer_url;
    if (!trailerUrl) return;

    // Create Modal Elements
    const modal = document.createElement('div');
    modal.className = 'trailer-modal';

    const modalContent = document.createElement('div');
    modalContent.className = 'modal-content';

    const closeBtn = document.createElement('span');
    closeBtn.className = 'close-trailer-btn';
    closeBtn.innerHTML = '&times;';

    const videoWrap = document.createElement('div');
    videoWrap.className = 'modal-video-wrap';

    let iframe;
    if (trailerUrl.includes('youtube.com') || trailerUrl.includes('youtu.be')) {
        const videoId = trailerUrl.split('v=')[1] || trailerUrl.split('/').pop();
        const ampersandPosition = videoId.indexOf('&');
        const finalVideoId = ampersandPosition !== -1 ? videoId.substring(0, ampersandPosition) : videoId;
        iframe = `<iframe src="https://www.youtube.com/embed/${finalVideoId}?autoplay=1&rel=0" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>`;
    } else if (trailerUrl.includes('vimeo.com')) {
        const videoId = trailerUrl.split('/').pop();
        iframe = `<iframe src="https://player.vimeo.com/video/${videoId}?autoplay=1" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>`;
    } else {
        // Fallback for other video sources, though not explicitly required
        iframe = `<iframe src="${trailerUrl}" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>`;
    }
    videoWrap.innerHTML = iframe;

    const modalFooter = document.createElement('div');
    modalFooter.className = 'modal-footer';
    
    const watchFullBtn = document.createElement('button');
    watchFullBtn.className = 'watch-full-content-btn';
    watchFullBtn.innerText = 'Watch Full Content';

    // Assemble Modal
    modalContent.appendChild(closeBtn);
    modalContent.appendChild(videoWrap);
    modalContent.appendChild(modalFooter);
    modalFooter.appendChild(watchFullBtn);
    modal.appendChild(modalContent);
    document.body.appendChild(modal);

    // Show the modal
    modal.style.display = 'flex';

    // Event Listeners
    const closeModal = () => {
        modal.style.display = 'none';
        videoWrap.innerHTML = ''; // Stop video playback by removing the iframe
        document.body.removeChild(modal);
    };

    closeBtn.onclick = closeModal;
    modal.onclick = (event) => {
        if (event.target === modal) {
            closeModal();
        }
    };

    watchFullBtn.onclick = () => {
        closeModal();
        openViewer(item); // Assumes openViewer is globally available
    };
}
