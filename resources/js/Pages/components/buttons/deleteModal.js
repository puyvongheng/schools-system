// utils/deleteModal.js
import { Modal, message } from 'ant-design-vue';
import { router } from '@inertiajs/vue3';

/**
 * Show a confirm modal and delete an item via Inertia.
 * @param {String} routeName - The name of the route to call.
 * @param {Number|String} id - The id of the item to delete.
 * @param {String} title - Optional custom modal title.
 */
export function confirmDelete(routeName, id, title = 'Are you sure you want to delete this item?') {
    Modal.confirm({
        title,
        okText: 'Yes',
        cancelText: 'No',
        onOk() {
            router.delete(route(routeName, id), {
                onSuccess: () => message.success('Deleted successfully!'),
                onError: (errors, response) => {
                    // If Inertia response exists
                    if (response) {
                        message.error(`Error ${response.status}: ${response.statusText || 'Unknown error'}`);
                        console.error('Delete error response:', response);
                    } 
                    // If validation or custom errors
                    else if (errors) {
                        const errorMsg = typeof errors === 'string' ? errors : JSON.stringify(errors);
                        message.error(`Error: ${errorMsg}`);
                        console.error('Delete error details:', errors);
                    } 
                    // Fallback generic error
                    else {
                        message.error('Failed to delete.');
                        console.error('Delete failed without response or errors.');
                    }
                },
            });
        },
    });
}
