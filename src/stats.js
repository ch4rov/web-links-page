// Share and Stats functionality

// Share Profile function
function shareProfile() {
    console.log('shareProfile called');
    const url = window.location.href;
    
    if (navigator.share) {
        navigator.share({
            title: 'Ilya «ch4rov» Goncharov',
            text: 'Check out my links!',
            url: url
        }).catch(() => {});
    } else {
        navigator.clipboard.writeText(url).then(() => {
            alert('Ссылка скопирована в буфер обмена!');
        }).catch((err) => {
            console.error('Clipboard error:', err);
        });
    }
}

console.log('Stats module loaded');
