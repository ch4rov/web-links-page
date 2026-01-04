// Music Now Playing - Last.fm Integration via PHP Proxy

async function getCurrentlyPlaying() {
    try {
        const response = await fetch('/api/lastfm.php');
        
        if (!response.ok) {
            throw new Error('API response error');
        }
        
        const data = await response.json();
        
        console.log('Last.fm API response:', data);
        
        if (data.recenttracks && data.recenttracks.track && data.recenttracks.track[0]) {
            const track = data.recenttracks.track[0];
            
            console.log('Track data:', track);
            console.log('Track @attr:', track['@attr']);
            console.log('nowplaying value:', track['@attr']?.nowplaying);
            
            // Check if currently playing
            const isPlaying = track['@attr'] && track['@attr'].nowplaying === 'true';
            
            console.log('isPlaying result:', isPlaying);
            
            if (isPlaying) {
                return {
                    name: track.name,
                    artist: track.artist['#text'] || track.artist,
                    isPlaying: true
                };
            }
        }
        
        return {
            isPlaying: false
        };
    } catch (error) {
        console.error('Last.fm API error:', error);
        return {
            isPlaying: false
        };
    }
}

// Update UI
async function updateSpotifyCard() {
    const spotifyTop = document.getElementById('spotify-top');
    const spotifyBottom = document.getElementById('spotify-bottom');
    const miniCard = document.getElementById('now-playing-mini');
    const miniText = document.getElementById('now-playing-text');
    
    console.log('Elements found:', {
        spotifyTop: !!spotifyTop,
        spotifyBottom: !!spotifyBottom,
        miniCard: !!miniCard,
        miniText: !!miniText
    });
    
    const nowPlaying = await getCurrentlyPlaying();
    
    console.log('Now playing status:', nowPlaying);
    
    if (nowPlaying && nowPlaying.isPlaying) {
        console.log('Music is playing - showing top button');
        // Show Spotify button at top with live badge
        if (spotifyTop) spotifyTop.style.display = 'flex';
        if (spotifyBottom) spotifyBottom.style.display = 'none';
        
        // Show mini card with track info
        if (miniText) miniText.textContent = `♫ ${nowPlaying.name} — ${nowPlaying.artist}`;
        if (miniCard) miniCard.style.display = 'block';
    } else {
        console.log('Music is NOT playing - showing bottom button');
        // Hide top Spotify button, show it at bottom
        if (spotifyTop) spotifyTop.style.display = 'none';
        if (spotifyBottom) spotifyBottom.style.display = 'flex';
        
        // Hide mini card
        if (miniCard) miniCard.style.display = 'none';
    }
}

// Update every 10 seconds
setInterval(updateSpotifyCard, 10000);

// First update on load
document.addEventListener('DOMContentLoaded', updateSpotifyCard);

console.log('Last.fm integration loaded');
