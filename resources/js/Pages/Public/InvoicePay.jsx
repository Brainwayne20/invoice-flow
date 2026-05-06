import { useState } from "react";
import axios from "axios";

export default function InvoicePay({ invoice, balance, stripeKey }) {
    const [loading, setLoading] = useState(false);

    const handlePayment = async () => {
        setLoading(true);

        const response = await axios.post("/stripe/payment-intent", {
            invoice_id: invoice.id,
            amount: balance,
        });

        const { clientSecret } = response.data;

        const stripe = window.Stripe(stripeKey);

        await stripe.redirectToCheckout({
            sessionId: clientSecret
        });

        setLoading(false);
    };

    return (
        <div className="min-h-screen flex items-center justify-center bg-gray-100 p-6">
            <div className="bg-white p-8 rounded-2xl shadow-lg w-full max-w-xl">
                <h1 className="text-2xl font-bold mb-4">
                    Invoice #{invoice.invoice_number}
                </h1>

                <p className="mb-2">
                    Client: {invoice.client.name}
                </p>

                <p className="mb-4 font-semibold text-lg">
                    Balance Due: ${balance}
                </p>

                {balance > 0 ? (
                    <button
                        onClick={handlePayment}
                        disabled={loading}
                        className="w-full bg-black text-white py-3 rounded-xl"
                    >
                        {loading ? "Processing..." : "Pay Now"}
                    </button>
                ) : (
                    <div className="text-green-600 font-semibold">
                        This invoice is fully paid
                    </div>
                )}
            </div>
        </div>
    );
}