export class HASH {
    constructor() {
        // No initialization needed (same as Python)
    }

    md5(data) {
        if (typeof data !== "string") {
            throw new TypeError("Data must be a string.");
        }

                return CryptoJS.MD5(data).toString();  // WORKS if CryptoJS loaded

        // Create MD5 hash (Browser + Node.js compatible)
        // return crypto.subtle.digest("MD5", new TextEncoder().encode(data))
        //     .then(buffer => {
        //         return [...new Uint8Array(buffer)]
        //             .map(b => b.toString(16).padStart(2, "0"))
        //             .join("");
        //     });
    }
}
