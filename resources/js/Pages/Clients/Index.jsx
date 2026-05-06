import React from 'react'
import { Head, Link } from '@inertiajs/react'

export default function Index({ clients }) {
    return (
        <div className="p-6">
            <Head title="Clients" />

            <div className="flex justify-between mb-4">
                <h1 className="text-2xl font-bold">Clients</h1>

                <Link
                    href="/clients/create"
                    className="px-4 py-2 bg-blue-600 text-white rounded"
                >
                    Create Client
                </Link>
            </div>

            <div className="bg-white shadow rounded">
                <table className="w-full">
                    <thead>
                        <tr className="border-b">
                            <th className="p-3 text-left">Name</th>
                            <th className="p-3 text-left">Email</th>
                            <th className="p-3 text-left">Phone</th>
                            <th className="p-3 text-left">Date</th>
                        </tr>
                    </thead>

                    <tbody>
                        {clients.data.map((client) => (
                            <tr key={client.id} className="border-b">
                                <td className="p-3">{client.name}</td>
                                <td className="p-3">{client.email}</td>
                                <td className="p-3">{client.phone}</td>
                                <td className="p-3">{client.created_at}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    )
}