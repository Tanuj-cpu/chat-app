document.addEventListener('DOMContentLoaded', () => {
    const ctaBtn = document.querySelector('.cta-btn');

    if (ctaBtn) {
        ctaBtn.addEventListener('click', () => {
            console.log('Activando modo Velocity...');
            // Aquí podrías añadir una clase de animación
        });
    }
});