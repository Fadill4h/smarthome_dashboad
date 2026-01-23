document.addEventListener('DOMContentLoaded', () => {
    // Clock Logic
    function updateClock() {
        const now = new Date();

        // Format Time: H:M:S
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        const timeString = `${hours}:${minutes}:${seconds}`;

        // Format Date: Day, DD Month YYYY
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const dateString = now.toLocaleDateString('en-US', options);

        const timeElement = document.getElementById('clock-time');
        const dateElement = document.getElementById('clock-date');

        if (timeElement) timeElement.textContent = timeString;
        if (dateElement) dateElement.textContent = dateString;
    }

    // Initialize clock
    updateClock();
    setInterval(updateClock, 1000);

    // Smooth entrance for cards
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.6s cubic-bezier(0.23, 1, 0.32, 1)';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 * (index + 1));
    });

    // Card click animation and redirect
    document.querySelectorAll('.card').forEach(card => {
        card.addEventListener('click', function (e) {
            e.preventDefault();
            const url = this.getAttribute('href');

            this.style.transition = 'all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
            this.style.transform = 'scale(0.95)';

            setTimeout(() => {
                window.location.href = url;
                // Reset for history back
                setTimeout(() => {
                    this.style.transform = '';
                }, 100);
            }, 200);
        });
    });

    // Fetch and update system stats
    function fetchSystemStats() {
        fetch('system_stats.php')
            .then(response => response.json())
            .then(data => {
                // CPU Usage
                const cpuElement = document.getElementById('cpu-usage');
                if (cpuElement) cpuElement.textContent = `${data.cpu_usage}%`;

                // RAM Usage
                const ramElement = document.getElementById('ram-usage');
                if (ramElement) {
                    ramElement.textContent = `${data.ram_usage}% (${data.ram_used_gb}/${data.ram_total_gb} GB)`;
                }

                // GPU Usage
                const gpuElement = document.getElementById('gpu-usage');
                if (gpuElement) {
                    gpuElement.textContent = data.gpu_usage !== null ? `${data.gpu_usage}%` : 'N/A';
                }

                // CPU Temp
                const cpuTempElement = document.getElementById('cpu-temp');
                if (cpuTempElement) {
                    cpuTempElement.textContent = data.cpu_temp !== null ? `${data.cpu_temp}°C` : 'N/A';
                }

                // GPU Temp
                const gpuTempElement = document.getElementById('gpu-temp');
                if (gpuTempElement) {
                    gpuTempElement.textContent = data.gpu_temp !== null ? `${data.gpu_temp}°C` : 'N/A';
                }

                // Uptime
                const uptimeElement = document.getElementById('uptime');
                if (uptimeElement) uptimeElement.textContent = data.uptime;
            })
            .catch(error => {
                console.error('Error fetching system stats:', error);
            });
    }

    // Initialize and set interval for stats polling
    fetchSystemStats();
    setInterval(fetchSystemStats, 3000); // Update every 3 seconds
});

// History back reset
window.addEventListener('pageshow', (event) => {
    document.querySelectorAll('.card').forEach(card => {
        card.style.transform = '';
        card.style.opacity = '1';
    });
});
