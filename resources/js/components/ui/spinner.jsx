import WindLoader from '../wind-loader.jsx';

/** The brand loader at button size, in the colour of the text beside it. */
function Spinner({ size = 16, ...props }) {
    return <WindLoader variant="breeze" tone="current" size={size} {...props} />;
}

export { Spinner };
