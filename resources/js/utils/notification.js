import { ElNotification as ElementNotification } from 'element-plus';

/**
 * Keep application notifications in one predictable viewport location.
 * Callers retain the Element Plus notification API and options.
 */
export function ElNotification(options = {}) {
    const notification = typeof options === 'string'
        ? { message: options }
        : options;

    return ElementNotification({
        ...notification,
        position: 'bottom-right',
    });
}

ElNotification.closeAll = (...args) => ElementNotification.closeAll(...args);
ElNotification.updateOffsets = (...args) => ElementNotification.updateOffsets(...args);
