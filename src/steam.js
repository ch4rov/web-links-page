// Steam Gaming Status Check

async function getSteamStatus() {
    try {
        const response = await fetch('/api/steam.php');
        
        if (!response.ok) {
            throw new Error('API response error');
        }
        
        const data = await response.json();
        
        console.log('Steam API response:', data);
        
        return {
            isPlaying: data.isPlaying || false,
            gameName: data.gameName || '',
            gameId: data.gameId || null
        };
    } catch (error) {
        console.error('Steam API error:', error);
        return {
            isPlaying: false
        };
    }
}

// Update UI
async function updateSteamCard() {
    const steamTop = document.getElementById('steam-top');
    const steamBottom = document.getElementById('steam-bottom');
    const gamingCard = document.getElementById('gaming-mini');
    const gamingText = document.getElementById('gaming-text');
    
    console.log('Steam elements found:', {
        steamTop: !!steamTop,
        steamBottom: !!steamBottom,
        gamingCard: !!gamingCard,
        gamingText: !!gamingText
    });
    
    const status = await getSteamStatus();
    
    console.log('Steam status:', status);
    
    if (status.isPlaying && status.gameName) {
        console.log('Playing game - showing top button');
        // Show Steam button at top with live badge
        if (steamTop) steamTop.style.display = 'flex';
        if (steamBottom) steamBottom.style.display = 'none';
        
        // Show gaming card with game name
        if (gamingText) gamingText.textContent = `🎮 ${status.gameName}`;
        if (gamingCard) gamingCard.style.display = 'block';
    } else {
        console.log('Not playing - showing bottom button');
        // Hide top Steam button, show it at bottom
        if (steamTop) steamTop.style.display = 'none';
        if (steamBottom) steamBottom.style.display = 'flex';
        
        // Hide gaming card
        if (gamingCard) gamingCard.style.display = 'none';
    }
}

// Update every 30 seconds
setInterval(updateSteamCard, 30000);

// First update on load
document.addEventListener('DOMContentLoaded', updateSteamCard);

console.log('Steam integration loaded');
