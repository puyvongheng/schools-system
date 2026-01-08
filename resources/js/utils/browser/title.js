export function updateTitle(unreadCount) {
    const base = document.title; // or page.props.app_name
    if (unreadCount > 0) {
        document.title =`(${unreadCount}) ${base} `;
 
    } else {
        document.title = base;
    }
}
