const menuButton = document.querySelector('.menu-button');
const navDrawer = document.querySelector('.nav-drawer');
const profileCircle = document.querySelector('.profile-circle');
const profileDrawer = document.querySelector('.profile-drawer');

// Toggle navigation drawer
menuButton.addEventListener('click', () => {
    console.log('Menu button clicked');
    navDrawer.classList.toggle('active');
    profileDrawer.classList.remove('active');
});

// Toggle profile drawer
profileCircle.addEventListener('click', (e) => {
    console.log('Profile circle clicked');
    e.stopPropagation();
    profileDrawer.classList.toggle('active');
    navDrawer.classList.remove('active');
});

// Close drawers when clicking outside
window.addEventListener('click', (e) => {
    if (!e.target.closest('.nav-drawer') && !e.target.closest('.menu-button')) {
        navDrawer.classList.remove('active');
    }
    if (!e.target.closest('.profile-drawer') && !e.target.closest('.profile-circle')) {
        profileDrawer.classList.remove('active');
    }
});

// Prevent profile drawer from closing when clicking inside
profileDrawer.addEventListener('click', (e) => {
    e.stopPropagation();
});