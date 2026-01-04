// Twitch Live Status Check

async function getTwitchLiveStatus() {
    try {
        const response = await fetch('/api/twitch.php');
        
        if (!response.ok) {
            throw new Error('API response error');
        }
        
        const data = await response.json();
        
        console.log('Twitch API response:', data);
        
        return {
            isLive: data.isLive || false,
            title: data.data?.title || '',
            game: data.data?.game_name || ''
        };
    } catch (error) {
        console.error('Twitch API error:', error);
        return {
            isLive: false
        };
    }
}

// Update UI
async function updateTwitchCard() {
    const twitchTop = document.getElementById('twitch-top');
    const twitchBottom = document.getElementById('twitch-bottom');
    
    console.log('Twitch elements found:', {
        twitchTop: !!twitchTop,
        twitchBottom: !!twitchBottom
    });
    
    const status = await getTwitchLiveStatus();
    
    console.log('Twitch status:', status);
    
    if (status.isLive) {
        console.log('Twitch is LIVE - showing top button');
        // Show Twitch button at top with live badge
        if (twitchTop) twitchTop.style.display = 'flex';
        if (twitchBottom) twitchBottom.style.display = 'none';
    } else {
        console.log('Twitch is OFFLINE - showing bottom button');
        // Hide top Twitch button, show it at bottom
        if (twitchTop) twitchTop.style.display = 'none';
        if (twitchBottom) twitchBottom.style.display = 'flex';
    }
}

// Update every 60 seconds (Twitch streams don't change as frequently)
setInterval(updateTwitchCard, 60000);

// First update on load
document.addEventListener('DOMContentLoaded', updateTwitchCard);

console.log('Twitch integration loaded');
