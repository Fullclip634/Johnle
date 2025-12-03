// Barangay Eco-Portal Frontend Application
class BarangayPortal {
    constructor() {
        this.currentSection = 'home';
        this.data = {
            announcements: [],
            officials: [],
            requests: [],
            reports: [],
            feedbacks: [],
            environmentalData: {
                airQuality: 85,
                wasteCollected: 1200,
                treesPlanted: 450,
                waterQuality: 92
            }
        };
        this.charts = {};
        this.init();
    }

    async init() {
        await this.loadInitialData();
        this.setupEventListeners();
        this.setupCharts();
        this.showNotification('Welcome to Barangay Eco-Portal!', 'info');
    }

    async loadInitialData() {
        try {
            // Load announcements
            const announcements = await this.fetchData('/api/announcements?recent=1&limit=5');
            this.renderAnnouncements(announcements);

            // Load officials
            const officials = await this.fetchData('/api/officials');
            this.renderOfficials(officials);

            // Load environmental data
            const envData = await this.fetchData('/api/environmental');
            this.updateEnvironmentalStats(envData);

            // Load recent feedback
            const feedbacks = await this.fetchData('/api/feedbacks?limit=5');
            this.renderFeedbacks(feedbacks);

        } catch (error) {
            console.error('Error loading initial data:', error);
            this.showNotification('Error loading data', 'error');
        }
    }

    async fetchData(endpoint) {
        const response = await fetch(endpoint);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const data = await response.json();
        return data.data || data;
    }

    setupEventListeners() {
        // Navigation
        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.showSection(e.target.dataset.section || e.target.closest('.nav-btn').dataset.section);
            });
        });

        // Service request form
        const serviceForm = document.getElementById('service-request-form');
        if (serviceForm) {
            serviceForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleServiceRequest(e);
            });

            // Dynamic sub-type loading
            const serviceType = serviceForm.querySelector('[name="service_type"]');
            const subType = serviceForm.querySelector('[name="sub_type"]');

            serviceType.addEventListener('change', (e) => {
                this.updateSubTypeOptions(e.target.value, subType);
            });
        }

        // Feedback form
        const feedbackForm = document.getElementById('feedback-form');
        if (feedbackForm) {
            feedbackForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleFeedback(e);
            });
        }
    }

    updateSubTypeOptions(serviceType, subTypeSelect) {
        const options = {
            certificate: [
                { value: 'barangay_clearance', text: 'Barangay Clearance' },
                { value: 'residency', text: 'Certificate of Residency' },
                { value: 'indigency', text: 'Indigency Certificate' }
            ],
            permit: [
                { value: 'business', text: 'Business Permit' },
                { value: 'construction', text: 'Construction Permit' },
                { value: 'event', text: 'Event Permit' }
            ],
            assistance: [
                { value: 'medical', text: 'Medical Assistance' },
                { value: 'educational', text: 'Educational Assistance' },
                { value: 'emergency', text: 'Emergency Relief' }
            ]
        };

        subTypeSelect.innerHTML = '<option value="">Select specific service</option>';
        if (options[serviceType]) {
            options[serviceType].forEach(option => {
                subTypeSelect.innerHTML += `<option value="${option.value}">${option.text}</option>`;
            });
        }
    }

    async handleServiceRequest(event) {
        const formData = new FormData(event.target);
        const requestData = {
            first_name: formData.get('first_name'),
            last_name: formData.get('last_name'),
            email: formData.get('email'),
            phone: formData.get('phone'),
            address: formData.get('address'),
            service_type: formData.get('service_type'),
            sub_type: formData.get('sub_type'),
            details: formData.get('details')
        };

        try {
            const response = await fetch('/api/requests', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData)
            });

            if (response.ok) {
                this.showNotification('Service request submitted successfully!', 'success');
                event.target.reset();
                await this.loadInitialData(); // Refresh data
            } else {
                throw new Error('Failed to submit request');
            }
        } catch (error) {
            console.error('Error submitting request:', error);
            this.showNotification('Failed to submit request. Please try again.', 'error');
        }
    }

    async handleFeedback(event) {
        const formData = new FormData(event.target);
        const feedbackData = {
            first_name: formData.get('first_name'),
            last_name: formData.get('last_name'),
            email: formData.get('email'),
            type: formData.get('type'),
            rating: parseInt(formData.get('rating')),
            content: formData.get('content')
        };

        try {
            const response = await fetch('/api/feedbacks', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(feedbackData)
            });

            if (response.ok) {
                this.showNotification('Feedback submitted successfully!', 'success');
                event.target.reset();
                await this.loadInitialData(); // Refresh data
            } else {
                throw new Error('Failed to submit feedback');
            }
        } catch (error) {
            console.error('Error submitting feedback:', error);
            this.showNotification('Failed to submit feedback. Please try again.', 'error');
        }
    }

    showSection(section) {
        // Hide all sections
        document.querySelectorAll('.content-section').forEach(sec => {
            sec.classList.add('hidden');
        });

        // Remove active class from all nav buttons
        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        // Show selected section
        const targetSection = document.getElementById(`${section}-section`);
        if (targetSection) {
            targetSection.classList.remove('hidden');
            targetSection.classList.add('fade-in');
        }

        // Add active class to clicked nav button
        const activeBtn = document.querySelector(`[data-section="${section}"]`);
        if (activeBtn) {
            activeBtn.classList.add('active');
        }

        this.currentSection = section;

        // Load section-specific data
        if (section === 'environment') {
            this.loadEnvironmentalData();
        }
    }

    renderAnnouncements(announcements) {
        const container = document.getElementById('announcements-list');
        if (!container) return;

        if (announcements.length === 0) {
            container.innerHTML = '<p class="text-gray-500 text-center py-8">No announcements available</p>';
            return;
        }

        container.innerHTML = announcements.map(announcement => `
            <div class="announcement-card ${announcement.type === 'emergency' ? 'emergency' : announcement.type === 'eco_alert' ? 'eco-alert' : ''}">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h4 class="font-semibold text-gray-900">${announcement.title}</h4>
                        <p class="text-sm text-gray-600 mt-1">${announcement.content}</p>
                    </div>
                    <div class="flex flex-col items-end space-y-2 ml-4">
                        <span class="badge ${announcement.priority}">${announcement.priority}</span>
                        <span class="text-xs text-gray-500">${new Date(announcement.created_at).toLocaleDateString()}</span>
                    </div>
                </div>
            </div>
        `).join('');

        this.data.announcements = announcements;
    }

    renderOfficials(officials) {
        const container = document.getElementById('officials-grid');
        if (!container) return;

        if (officials.length === 0) {
            container.innerHTML = '<p class="text-gray-500 text-center py-8">No officials available</p>';
            return;
        }

        container.innerHTML = officials.map(official => `
            <div class="official-card">
                <img src="${official.image || '/assets/images/default-avatar.png'}" alt="${official.name}" onerror="this.src='/assets/images/default-avatar.png'">
                <h3 class="font-semibold text-lg text-gray-900">${official.name}</h3>
                <p class="text-green-600 font-medium">${official.position}</p>
                <div class="mt-4 space-y-2 text-sm text-gray-600">
                    ${official.email ? `<p><i class="fas fa-envelope mr-2"></i>${official.email}</p>` : ''}
                    ${official.phone ? `<p><i class="fas fa-phone mr-2"></i>${official.phone}</p>` : ''}
                </div>
            </div>
        `).join('');

        this.data.officials = officials;
    }

    renderFeedbacks(feedbacks) {
        const container = document.getElementById('feedback-list');
        if (!container) return;

        if (feedbacks.length === 0) {
            container.innerHTML = '<p class="text-gray-500 text-center py-8">No feedback available</p>';
            return;
        }

        container.innerHTML = feedbacks.map(feedback => `
            <div class="feedback-card">
                <div class="flex items-start justify-between mb-2">
                    <div class="flex items-center space-x-2">
                        <span class="font-semibold text-gray-900">${feedback.first_name} ${feedback.last_name}</span>
                        <span class="badge ${feedback.type}">${feedback.type}</span>
                    </div>
                    <div class="feedback-rating">
                        ${this.renderStars(feedback.rating)}
                    </div>
                </div>
                <p class="text-gray-700">${feedback.content}</p>
                <p class="text-xs text-gray-500 mt-2">${new Date(feedback.created_at).toLocaleDateString()}</p>
            </div>
        `).join('');

        this.data.feedbacks = feedbacks;
    }

    renderStars(rating) {
        let stars = '';
        for (let i = 1; i <= 5; i++) {
            stars += `<i class="fas fa-star ${i <= rating ? 'star' : 'star empty'}"></i>`;
        }
        return stars;
    }

    updateEnvironmentalStats(envData) {
        // Update stat cards
        if (envData.air_quality !== undefined) {
            document.getElementById('air-quality').textContent = envData.air_quality.value + envData.air_quality.unit;
        }
        if (envData.waste_collection !== undefined) {
            document.getElementById('waste-collected').textContent = envData.waste_collection.value + envData.waste_collection.unit;
        }
        if (envData.water_quality !== undefined) {
            document.getElementById('water-quality').textContent = envData.water_quality.value + envData.water_quality.unit;
        }

        this.data.environmentalData = envData;
    }

    async loadEnvironmentalData() {
        try {
            // Load environmental alerts
            const alerts = [
                {
                    type: 'air_quality',
                    level: 'warning',
                    message: 'Air quality is moderate. Consider limiting outdoor activities.',
                    value: 85,
                    unit: 'AQI'
                }
            ];

            this.renderEnvironmentalAlerts(alerts);

            // Load chart data
            await this.loadChartData();
        } catch (error) {
            console.error('Error loading environmental data:', error);
        }
    }

    renderEnvironmentalAlerts(alerts) {
        const container = document.getElementById('environmental-alerts');
        if (!container) return;

        if (alerts.length === 0) {
            container.innerHTML = '<p class="text-gray-500 text-center py-4">No environmental alerts</p>';
            return;
        }

        container.innerHTML = alerts.map(alert => `
            <div class="bg-${alert.level === 'critical' ? 'red' : 'yellow'}-50 border border-${alert.level === 'critical' ? 'red' : 'yellow'}-200 rounded-lg p-4">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-${alert.level === 'critical' ? 'red' : 'yellow'}-600 mr-3"></i>
                    <div>
                        <p class="font-semibold text-${alert.level === 'critical' ? 'red' : 'yellow'}-800">${alert.message}</p>
                        <p class="text-sm text-${alert.level === 'critical' ? 'red' : 'yellow'}-700">Current: ${alert.value}${alert.unit}</p>
                    </div>
                </div>
            </div>
        `).join('');
    }

    setupCharts() {
        // Air Quality Chart
        const airQualityCtx = document.getElementById('air-quality-chart');
        if (airQualityCtx) {
            this.charts.airQuality = new Chart(airQualityCtx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [{
                        label: 'Air Quality Index',
                        data: [80, 82, 85, 83, 87, 85],
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: false,
                            min: 0,
                            max: 500
                        }
                    }
                }
            });
        }

        // Waste Collection Chart
        const wasteCtx = document.getElementById('waste-chart');
        if (wasteCtx) {
            this.charts.waste = new Chart(wasteCtx, {
                type: 'bar',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [{
                        label: 'Waste Collected (kg)',
                        data: [1100, 1150, 1200, 1180, 1220, 1200],
                        backgroundColor: 'rgba(34, 197, 94, 0.6)',
                        borderColor: 'rgb(34, 197, 94)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }

    async loadChartData() {
        // This would load real data from the API
        // For now, using sample data
        try {
            // Update charts with new data if needed
            if (this.charts.airQuality) {
                // Update air quality chart
            }
            if (this.charts.waste) {
                // Update waste chart
            }
        } catch (error) {
            console.error('Error loading chart data:', error);
        }
    }

    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()" class="ml-4 text-lg">&times;</button>
            </div>
        `;

        document.body.appendChild(notification);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }
}

// Utility functions
function toggleMobileMenu() {
    const mobileMenu = document.getElementById('mobile-menu');
    mobileMenu.classList.toggle('hidden');
}

// Initialize application when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.barangayPortal = new BarangayPortal();
});
