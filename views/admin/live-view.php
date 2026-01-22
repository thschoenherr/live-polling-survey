<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live View: <?= htmlspecialchars($survey->question) ?></title>
    <link rel="stylesheet" href="/assets/css/live.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode/1.5.1/qrcode.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="live-view-body">
    <div class="live-container">
        <!-- Header -->
        <header class="live-header">
            <div class="header-content">
                <h1 class="survey-title">
                    <i class="fas fa-poll"></i>
                    <?= htmlspecialchars($survey->question) ?>
                </h1>
                <div class="live-status">
                    <span class="status-indicator" id="connection-status">
                        <i class="fas fa-circle"></i> Live
                    </span>
                    <span class="vote-counter">
                        <i class="fas fa-users"></i>
                        <span id="total-votes">0</span> Stimmen
                    </span>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="live-main">
            <div class="live-grid">
                <!-- QR Code Section -->
                <div class="qr-section">
                    <div class="qr-card">
                        <h2 class="qr-title">
                            <i class="fas fa-qrcode"></i>
                            Jetzt abstimmen!
                        </h2>
                        <div class="qr-container">
                            <canvas id="qr-code"></canvas>
                        </div>
                        <div class="qr-info">
                            <p class="qr-instruction">
                                QR-Code scannen oder Link öffnen:
                            </p>
                            <div class="url-display">
                                <input type="text" id="answer-url" readonly value="<?= htmlspecialchars($answerUrl) ?>">
                                <button type="button" class="copy-btn" onclick="copyAnswerUrl()">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart Section -->
                <div class="chart-section">
                    <div class="chart-card">
                        <h2 class="chart-title">
                            <i class="fas fa-chart-bar"></i>
                            Ergebnisse
                        </h2>
                        <div class="chart-container">
                            <canvas id="results-chart"></canvas>
                        </div>
                        <div class="chart-legend" id="chart-legend">
                            <!-- Legend will be populated by JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer Controls -->
        <footer class="live-footer">
            <div class="footer-controls">
                <button type="button" class="control-btn" onclick="toggleFullscreen()">
                    <i class="fas fa-expand"></i>
                    <span>Vollbild</span>
                </button>
                
                <button type="button" class="control-btn" onclick="refreshData()">
                    <i class="fas fa-sync-alt"></i>
                    <span>Aktualisieren</span>
                </button>
                
                <a href="/?route=survey/results&id=<?= urlencode($survey->id) ?>" class="control-btn">
                    <i class="fas fa-table"></i>
                    <span>Tabelle</span>
                </a>
                
                <a href="/?route=surveys" class="control-btn">
                    <i class="fas fa-arrow-left"></i>
                    <span>Zurück</span>
                </a>
            </div>
        </footer>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loading-overlay">
        <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Lade Live-Daten...</p>
        </div>
    </div>

    <script>
        // Survey data
        const surveyData = {
            id: '<?= $survey->id ?>',
            question: <?= json_encode($survey->question) ?>,
            options: <?= json_encode($survey->options) ?>,
            answerUrl: <?= json_encode($answerUrl) ?>
        };
        
        // Global variables
        let chart = null;
        let eventSource = null;
        let currentData = {
            optionCounts: new Array(surveyData.options.length).fill(0),
            totalVotes: 0,
            version: 0
        };
        
        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Initializing Live View for survey:', surveyData.id);
            
            // Load initial data first
            loadInitialData().then(() => {
                initializeQRCode();
                initializeChart();
                initializeSSE();
                hideLoading();
            }).catch(error => {
                console.error('Failed to load initial data:', error);
                // Continue with initialization even if initial data fails
                initializeQRCode();
                initializeChart();
                initializeSSE();
                hideLoading();
            });
        });
        
        // Load initial vote data
        async function loadInitialData() {
            try {
                const response = await fetch(`/?route=sse&survey=${surveyData.id}&lastVersion=0`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'text/event-stream'
                    }
                });
                
                // For initial load, we'll get the data via a simple API call instead
                // This is a workaround since we can't easily parse SSE in a fetch
                console.log('Initial data load attempted');
            } catch (error) {
                console.error('Initial data load failed:', error);
            }
        }
        
        // QR Code generation
        function initializeQRCode() {
            const canvas = document.getElementById('qr-code');
            
            // Try to use QRCode library first
            if (typeof QRCode !== 'undefined') {
                QRCode.toCanvas(canvas, surveyData.answerUrl, {
                    width: 280,
                    height: 280,
                    margin: 2,
                    color: {
                        dark: '#2c3e50',
                        light: '#ffffff'
                    }
                }, function(error) {
                    if (error) {
                        console.error('QR Code generation failed:', error);
                        showQRCodeFallback();
                    } else {
                        console.log('QR Code generated successfully');
                    }
                });
            } else {
                console.warn('QRCode library not available, using fallback');
                showQRCodeFallback();
            }
        }
        
        // Fallback QR Code display
        function showQRCodeFallback() {
            const canvas = document.getElementById('qr-code');
            const container = document.querySelector('.qr-container');
            
            // Hide canvas
            canvas.style.display = 'none';
            
            // Try Google Charts API as fallback
            const qrUrl = `https://chart.googleapis.com/chart?chs=280x280&cht=qr&chl=${encodeURIComponent(surveyData.answerUrl)}`;
            
            // Create fallback content with Google Charts QR
            const fallback = document.createElement('div');
            fallback.className = 'qr-fallback';
            fallback.innerHTML = `
                <img src="${qrUrl}" 
                     alt="QR Code" 
                     width="280" 
                     height="280"
                     style="border-radius: 8px;"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <div class="qr-fallback-content" style="display: none;">
                    <i class="fas fa-qrcode qr-fallback-icon"></i>
                    <p class="qr-fallback-text">QR-Code nicht verfügbar</p>
                    <p class="qr-fallback-instruction">Nutzen Sie den Link unten:</p>
                </div>
            `;
            
            // Add CSS for fallback
            const style = document.createElement('style');
            style.textContent = `
                .qr-fallback {
                    width: 280px;
                    height: 280px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    background: #f8f9fa;
                    border-radius: 8px;
                }
                .qr-fallback-content {
                    text-align: center;
                    color: #6c757d;
                    padding: 20px;
                }
                .qr-fallback-icon {
                    font-size: 48px;
                    margin-bottom: 16px;
                    opacity: 0.5;
                }
                .qr-fallback-text {
                    font-size: 16px;
                    font-weight: 600;
                    margin: 8px 0;
                }
                .qr-fallback-instruction {
                    font-size: 14px;
                    margin: 4px 0 0 0;
                }
            `;
            document.head.appendChild(style);
            
            container.appendChild(fallback);
        }
        
        // Chart initialization
        function initializeChart() {
            const ctx = document.getElementById('results-chart').getContext('2d');
            
            // Fallback falls Chart.js nicht geladen
            if (typeof Chart === 'undefined') {
                console.error('Chart.js library not loaded');
                document.querySelector('.chart-container').innerHTML = '<p style="text-align: center; color: #666;">Diagramm konnte nicht geladen werden</p>';
                return;
            }
            
            console.log('Initializing chart with data:', currentData);
            
            chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: surveyData.options,
                    datasets: [{
                        data: currentData.optionCounts,
                        backgroundColor: [
                            '#667eea', '#764ba2', '#f093fb', '#f5576c',
                            '#4facfe', '#00f2fe', '#43e97b', '#38f9d7',
                            '#ffecd2', '#fcb69f'
                        ],
                        borderColor: '#ffffff',
                        borderWidth: 2,
                        borderRadius: 8,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const count = context.parsed.y;
                                    const total = currentData.totalVotes;
                                    const percentage = total > 0 ? Math.round((count / total) * 100) : 0;
                                    return `${count} Stimmen (${percentage}%)`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                font: {
                                    size: 14
                                }
                            },
                            grid: {
                                color: 'rgba(0,0,0,0.1)'
                            }
                        },
                        x: {
                            ticks: {
                                font: {
                                    size: 14,
                                    weight: 'bold'
                                },
                                maxRotation: 45
                            },
                            grid: {
                                display: false
                            }
                        }
                    },
                    animation: {
                        duration: 750,
                        easing: 'easeInOutQuart'
                    }
                }
            });
            
            console.log('Chart initialized successfully');
            updateLegend();
        }
        
        // Server-Sent Events
        function initializeSSE() {
            const sseUrl = `/?route=sse&survey=${surveyData.id}&lastVersion=${currentData.version}`;
            console.log('Connecting to SSE:', sseUrl);
            
            eventSource = new EventSource(sseUrl);
            
            eventSource.onmessage = function(event) {
                try {
                    const data = JSON.parse(event.data);
                    console.log('SSE data received:', data);
                    
                    if (data.type === 'update') {
                        updateChartData(data);
                        updateConnectionStatus('connected');
                    } else if (data.type === 'heartbeat') {
                        updateConnectionStatus('connected');
                    } else if (data.type === 'error') {
                        console.error('SSE error:', data.message);
                        updateConnectionStatus('error');
                    }
                } catch (error) {
                    console.error('SSE data parsing error:', error);
                }
            };
            
            eventSource.onerror = function(event) {
                console.error('SSE connection error:', event);
                updateConnectionStatus('error');
                
                // Reconnect after 5 seconds
                setTimeout(() => {
                    if (eventSource.readyState === EventSource.CLOSED) {
                        console.log('Attempting to reconnect SSE...');
                        initializeSSE();
                    }
                }, 5000);
            };
            
            eventSource.onopen = function(event) {
                console.log('SSE connection opened');
                updateConnectionStatus('connected');
            };
        }
        
        // Update chart with new data
        function updateChartData(data) {
            console.log('Updating chart with data:', data);
            
            currentData.optionCounts = data.optionCounts || currentData.optionCounts;
            currentData.totalVotes = data.totalVotes || 0;
            currentData.version = data.version || currentData.version;
            
            // Update chart if it exists
            if (chart) {
                chart.data.datasets[0].data = currentData.optionCounts;
                chart.update('active');
                console.log('Chart updated with counts:', currentData.optionCounts);
            } else {
                console.warn('Chart not initialized yet');
            }
            
            // Update vote counter
            document.getElementById('total-votes').textContent = currentData.totalVotes;
            
            // Update legend
            updateLegend();
        }
        
        // Update legend with percentages
        function updateLegend() {
            const legendContainer = document.getElementById('chart-legend');
            legendContainer.innerHTML = '';
            
            surveyData.options.forEach((option, index) => {
                const count = currentData.optionCounts[index] || 0;
                const percentage = currentData.totalVotes > 0 ? 
                    Math.round((count / currentData.totalVotes) * 100) : 0;
                
                const legendItem = document.createElement('div');
                legendItem.className = 'legend-item';
                legendItem.innerHTML = `
                    <div class="legend-color" style="background-color: ${chart.data.datasets[0].backgroundColor[index]}"></div>
                    <div class="legend-text">
                        <span class="legend-option">${option}</span>
                        <span class="legend-stats">${count} (${percentage}%)</span>
                    </div>
                `;
                
                legendContainer.appendChild(legendItem);
            });
        }
        
        // Connection status
        function updateConnectionStatus(status) {
            const statusElement = document.getElementById('connection-status');
            const icon = statusElement.querySelector('i');
            
            statusElement.className = 'status-indicator';
            
            switch (status) {
                case 'connected':
                    statusElement.classList.add('connected');
                    icon.className = 'fas fa-circle';
                    statusElement.innerHTML = '<i class="fas fa-circle"></i> Live';
                    break;
                case 'error':
                    statusElement.classList.add('error');
                    icon.className = 'fas fa-exclamation-circle';
                    statusElement.innerHTML = '<i class="fas fa-exclamation-circle"></i> Verbindungsfehler';
                    break;
                default:
                    statusElement.classList.add('connecting');
                    icon.className = 'fas fa-spinner fa-spin';
                    statusElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verbinde...';
            }
        }
        
        // Utility functions
        function copyAnswerUrl() {
            const urlInput = document.getElementById('answer-url');
            urlInput.select();
            urlInput.setSelectionRange(0, 99999);
            
            try {
                document.execCommand('copy');
                showNotification('Link kopiert!');
            } catch (err) {
                console.error('Copy failed:', err);
            }
        }
        
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen();
            } else {
                document.exitFullscreen();
            }
        }
        
        function refreshData() {
            if (eventSource) {
                eventSource.close();
            }
            showLoading();
            setTimeout(() => {
                initializeSSE();
                hideLoading();
            }, 1000);
        }
        
        function showLoading() {
            document.getElementById('loading-overlay').style.display = 'flex';
        }
        
        function hideLoading() {
            document.getElementById('loading-overlay').style.display = 'none';
        }
        
        function showNotification(message) {
            // Simple notification - could be enhanced with a proper notification system
            const notification = document.createElement('div');
            notification.className = 'notification';
            notification.textContent = message;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #28a745;
                color: white;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                z-index: 10000;
                animation: slideIn 0.3s ease;
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
        
        // Cleanup on page unload
        window.addEventListener('beforeunload', function() {
            if (eventSource) {
                eventSource.close();
            }
        });
    </script>
</body>
</html>