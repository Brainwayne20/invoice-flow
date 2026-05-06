public function definition(): array
{
    return [
        'client_id' => \App\Models\Client::factory(),
        'invoice_number' => 'INV-' . $this->faker->unique()->numberBetween(1000, 9999),
        'total' => $this->faker->randomFloat(2, 100, 5000),
        'status' => $this->faker->randomElement(['paid', 'sent', 'overdue']),
        'issue_date' => now()->subDays(rand(1, 120)),
        'due_date' => now()->addDays(rand(5, 30)),
        'paid_at' => $this->faker->optional()->dateTimeThisMonth(),
    ];
}