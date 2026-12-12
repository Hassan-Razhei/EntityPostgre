/**
 * Coalesce repeated calls into one animation frame.
 * Later calls update the arguments passed to the frame callback.
 */
export function createRafCoalescer(callback, {
    request = (fn) => requestAnimationFrame(fn),
    cancel = (id) => cancelAnimationFrame(id),
} = {}) {
    let frame = null
    let pendingArgs = null

    const schedule = (...args) => {
        pendingArgs = args
        if (frame !== null) return
        frame = request(() => {
            frame = null
            const argsToPass = pendingArgs
            pendingArgs = null
            callback(...argsToPass)
        })
    }

    const cancelPending = () => {
        if (frame !== null) { cancel(frame); frame = null }
        pendingArgs = null
    }

    return { schedule, cancel: cancelPending }
}
