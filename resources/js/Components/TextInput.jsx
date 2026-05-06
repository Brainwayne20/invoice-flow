import { forwardRef, useEffect, useImperativeHandle, useRef } from 'react';

export default forwardRef(function TextInput(
    { type = 'text', className = '', isFocused = false, ...props },
    ref,
) {
    const localRef = useRef(null);

    useImperativeHandle(ref, () => ({
        focus: () => localRef.current?.focus(),
    }));

    useEffect(() => {
        if (isFocused) {
            localRef.current?.focus();
        }
    }, [isFocused]);

    return (
        <input
            {...props}
            type={type}
            ref={localRef}
            className={
                `
                block w-full rounded-lg border border-gray-300
                bg-white text-gray-900
                shadow-sm
                focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none

                dark:border-gray-600
                dark:bg-gray-700
                dark:text-white
                dark:placeholder-gray-400

                transition duration-200
                ${className}
                `
            }
        />
    );
});