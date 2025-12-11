        </div>
    </div>
    <footer class="footer mt-auto py-3">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0 text-muted">&copy; <?= date('Y') ?> <?= __('system_name') ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0 text-muted"><?= __('contact_support') ?>: support@kebele.gov.et</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Enable Bootstrap tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });

        // Update notification badges
        function updateNotificationBadges() {
            $.get('ajax/get_notification_counts.php', function(data) {
                if (data.pending_requests > 0) {
                    $('#pending-requests-badge').text(data.pending_requests).show();
                } else {
                    $('#pending-requests-badge').hide();
                }
                
                if (data.pending_appointments > 0) {
                    $('#pending-appointments-badge').text(data.pending_appointments).show();
                } else {
                    $('#pending-appointments-badge').hide();
                }
                
                if (data.unread_notifications > 0) {
                    $('#unread-notifications-badge').text(data.unread_notifications).show();
                } else {
                    $('#unread-notifications-badge').hide();
                }
            });
        }

        // Update badges every minute
        setInterval(updateNotificationBadges, 60000);
    </script>
</body>
</html> 