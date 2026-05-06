import { useState } from "react";
import { router } from "@inertiajs/react";

export default function Create({ clients }) {
    const [clientId, setClientId] = useState("");
    const [items, setItems] = useState([
        { description: "", quantity: 1, unit_price: 0 }
    ]);

    const addItem = () => {
        setItems([...items, { description: "", quantity: 1, unit_price: 0 }]);
    };

    const updateItem = (index, field, value) => {
        const newItems = [...items];
        newItems[index][field] = value;
        setItems(newItems);
    };

    const submit = (e) => {
        e.preventDefault();

        router.post("/invoices", {
            client_id: clientId,
            items,
        });
    };

    return (
        <div className="p-6 max-w-3xl">
            <h1 className="text-2xl font-bold mb-4">Create Invoice</h1>

            <form onSubmit={submit}>

                {/* CLIENT */}
                <select
                    className="border p-2 w-full mb-4"
                    onChange={(e) => setClientId(e.target.value)}
                >
                    <option value="">Select Client</option>
                    {clients.map((c) => (
                        <option key={c.id} value={c.id}>
                            {c.name}
                        </option>
                    ))}
                </select>

                {/* ITEMS */}
                {items.map((item, i) => (
                    <div key={i} className="flex gap-2 mb-2">
                        <input
                            placeholder="Description"
                            className="border p-2 flex-1"
                            onChange={(e) =>
                                updateItem(i, "description", e.target.value)
                            }
                        />
                        <input
                            type="number"
                            placeholder="Qty"
                            className="border p-2 w-20"
                            onChange={(e) =>
                                updateItem(i, "quantity", e.target.value)
                            }
                        />
                        <input
                            type="number"
                            placeholder="Price"
                            className="border p-2 w-24"
                            onChange={(e) =>
                                updateItem(i, "unit_price", e.target.value)
                            }
                        />
                    </div>
                ))}

                <button
                    type="button"
                    onClick={addItem}
                    className="mb-4 bg-gray-200 px-3 py-1"
                >
                    + Add Item
                </button>

                <button className="bg-blue-600 text-white px-4 py-2">
                    Save Invoice
                </button>
            </form>
        </div>
    );
}