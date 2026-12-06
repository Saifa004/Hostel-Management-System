document.addEventListener("DOMContentLoaded", function () {

    const bell = document.getElementById("notificationBell");
    const dropdown = document.getElementById("notificationDropdown");
    const countBadge = document.getElementById("notificationCount");
    const notificationList = document.getElementById("notificationList");

    if (!bell || !dropdown || !countBadge || !notificationList) {
        return;
    }

    // Identify which portal is requesting notifications
    const isAdminPage = document.body.classList.contains("admin-theme");
    const portal = isAdminPage ? "Admin" : "Student";

    // Load notifications
    function loadNotifications() {

        fetch("get-notifications.php?portal=" + encodeURIComponent(portal))
            .then(response => response.json())
            .then(data => {

                if (!data.success) {
                    console.error("Notification loading failed:", data.message);
                    return;
                }

                // Update unread count
                countBadge.textContent = data.unread_count;

                countBadge.style.display =
                    data.unread_count > 0 ? "flex" : "none";

                // Clear old notifications
                notificationList.innerHTML = "";

                if (data.notifications.length === 0) {

                    notificationList.innerHTML =
                        '<div class="no-notifications">No notifications yet.</div>';

                    return;
                }

                // Display notifications
                data.notifications.forEach(notification => {

                    const item = document.createElement("div");

                    item.className = "notification-item";

                    if (Number(notification.Is_Read) === 0) {
                        item.classList.add("unread");
                    }

                    const title = document.createElement("h4");
                    title.textContent = notification.Notification_Title;

                    const message = document.createElement("p");
                    message.textContent = notification.Notification_Message;

                    const date = document.createElement("small");
                    date.textContent = notification.Created_At;

                    item.appendChild(title);
                    item.appendChild(message);
                    item.appendChild(date);

                    // Mark as read and open related page
                    item.addEventListener("click", function () {

                        const openLink = function () {

                            if (notification.Related_Link) {
                                window.location.href = notification.Related_Link;
                            } else {
                                loadNotifications();
                            }
                        };

                        if (Number(notification.Is_Read) === 0) {

                            const formData = new FormData();

                            formData.append(
                                "notification_id",
                                notification.Notification_ID
                            );

                            formData.append("portal", portal);

                            fetch("mark-notification-read.php", {
                                method: "POST",
                                body: formData
                            })
                            .then(response => response.json())
                            .then(result => {

                                if (result.success) {
                                    openLink();
                                } else {
                                    console.error(
                                        "Unable to mark notification as read:",
                                        result.message
                                    );
                                }

                            })
                            .catch(error => {
                                console.error("Notification error:", error);
                            });

                        } else {
                            openLink();
                        }

                    });

                    notificationList.appendChild(item);

                });

            })
            .catch(error => {
                console.error("Notification error:", error);
            });

    }

    // Open and close notification dropdown
    bell.addEventListener("click", function () {
        dropdown.classList.toggle("show");
        loadNotifications();
    });

    // Close dropdown when clicking outside
    document.addEventListener("click", function (event) {

        if (!bell.contains(event.target) &&
            !dropdown.contains(event.target)) {

            dropdown.classList.remove("show");
        }

    });

    // Load unread count when page opens
    loadNotifications();

    // Refresh notifications every 30 seconds
    setInterval(loadNotifications, 30000);

});
