/**
 * Minimal SVG renderer for Font Awesome icon definitions.
 *
 * The upstream react-fontawesome package pulls in the whole svg-core runtime
 * (DOM watchers, mutation observers, CSS injection and legacy shims) just to
 * render a <path>. Public and admin pages only need the small subset below:
 * viewBox + path + currentColor, with the same 1em sizing contract.
 */
export default function FontAwesomeIcon({ icon, className = '', style = {}, 'aria-hidden': ariaHidden = true, ...props }) {
    const definition = Array.isArray(icon?.icon) ? icon.icon : (Array.isArray(icon) ? icon : null);
    if (!definition) {
        return null;
    }

    const [width, height, , , path] = definition;

    return (
        <svg
            viewBox={`0 0 ${width} ${height}`}
            fill="currentColor"
            focusable="false"
            aria-hidden={ariaHidden}
            className={className}
            style={{
                boxSizing: 'content-box',
                display: 'inline-block',
                height: '1em',
                overflow: 'visible',
                verticalAlign: '-0.125em',
                width: '1.25em',
                ...style,
            }}
            {...props}
        >
            <path d={path} />
        </svg>
    );
}
