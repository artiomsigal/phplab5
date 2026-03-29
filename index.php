<?php
declare(strict_types=1);

class Transaction
{
    private int $id;
    public function getId() : int
    {
        return $this->id;
    }
    private string $date;
    public function getDate() : string
    {
        return $this->date;
    }
    private float $amount;
    public function getAmount() : float
    {
        return $this->amount;
    }
    private string $description;
    public function getDescription() : string
    {
        return $this->description;
    }
    private string $merchant;
    public function getMerchant() : string
    {
        return $this->merchant;
    }
    public function __construct(
        int $id,
        string $date,
        float $amount,
        string $description,
        string $merchant
    ) {
        $this->id = $id;
        $this->date = $date;
        $this->amount = $amount;
        $this->description = $description;
        $this->merchant = $merchant;
    }
    public function getDaySinceTransaction() : int
    {
        $currentDate = new DateTime();
        $transactionDate = new DateTime($this->date);
        $interval = $currentDate->diff($transactionDate);
        return $interval->days;
    }
}

class TransactionRepository implements TransactionStorageInterface {

    private array $transactions = [];

    public function addTransaction(Transaction $transaction): void {
        $this->transactions[] = $transaction;
    }

    public function removeTransactionById(int $id): void {
        foreach ($this->transactions as $key => $transaction) {
            if ($transaction->getId() === $id) {
                unset($this->transactions[$key]);
            }
        }
        $this->transactions = array_values($this->transactions);
    }

    public function getAllTransactions(): array {
        return $this->transactions;
    }

    public function findById(int $id): ?Transaction {
        foreach ($this->transactions as $transaction) {
            if ($transaction->getId() === $id) {
                return $transaction;
            }
        }
        return null;
    }
}

class TransactionManager{
    public function __construct(
        private TransactionStorageInterface $repository
    ) {     
    }

    public function calculateTotalAmount() : float
    {
        $total = 0.0;
        foreach ($this->repository->getAllTransactions() as $transaction) {
            $total += $transaction->getAmount();
        }
        return $total;
    }

    public function calculateTotalAmountByDateRange(string $startDate, string $endDate): float
    {
        $total = 0.0;
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        foreach ($this->repository->getAllTransactions() as $transaction) {
            $transactionDate = new DateTime($transaction->getDate());
            if ($transactionDate >= $start && $transactionDate <= $end) {
                $total += $transaction->getAmount();
            }
        }
        return $total;
    }

    public function countTransactionsByMerchant(string $merchant): int
    {
        $count = 0;
        foreach ($this->repository->getAllTransactions() as $transaction) {
            if ($transaction->getMerchant() === $merchant) {
                $count++;
            }
        }
        return $count;
    }
    
    public function sortTransactionsByDate(): array 
    {
        $transactions = $this->repository->getAllTransactions();
        usort($transactions, function($a, $b) {
            return strtotime($a->getDate()) <=> strtotime($b->getDate());
        });
        return $transactions;
    }

    public function sortTransactionsByAmountDesc(): array       
    {
        $transactions = $this->repository->getAllTransactions();
        usort($transactions, function($a, $b) {
            return $b->getAmount() <=> $a->getAmount();
        });
        return $transactions;
    }
}

final class TransactionTableRenderer {

    public function render(array $transactions): string {
        $html = "<table border='1' cellpadding='8' cellspacing='0'>";
        
        $html .= "<tr>
            <th>ID</th>
            <th>Date</th>
            <th>Amount</th>
            <th>Description</th>
            <th>Merchant</th>
            <th>Category</th>
            <th>Days Ago</th>
        </tr>";

        foreach ($transactions as $transaction) {

            $html .= "<tr>";
            $html .= "<td>" . $transaction->getId() . "</td>";
            $html .= "<td>" . $transaction->getDate() . "</td>";
            $html .= "<td>" . $transaction->getAmount() . "</td>";
            $html .= "<td>" . $transaction->getDescription() . "</td>";
            $html .= "<td>" . $transaction->getMerchant() . "</td>";
            $html .= "<td>" . $this->getCategory($transaction->getMerchant()) . "</td>";
            $html .= "<td>" . $transaction->getDaysSinceTransaction() . "</td>";
            $html .= "</tr>";
        }

        $html .= "</table>";

        return $html;
    }
    private function getCategory(string $merchant): string {
        $categories = [
            'Starbucks' => 'Food',
            'Amazon' => 'Shopping',
            'Uber' => 'Transport'
        ];

        return $categories[$merchant] ?? 'Other';
    }
}

$repo = new TransactionRepository();

$repo->addTransaction(new Transaction(1, '2026-03-01', 100, 'Coffee', 'Starbucks'));
$repo->addTransaction(new Transaction(2, '2026-03-02', 250, 'Books', 'Amazon'));
$repo->addTransaction(new Transaction(3, '2026-03-03', 50, 'Taxi', 'Uber'));
$repo->addTransaction(new Transaction(4, '2026-03-04', 120, 'Food', 'McDonalds'));
$repo->addTransaction(new Transaction(5, '2026-03-05', 300, 'Electronics', 'Apple'));
$repo->addTransaction(new Transaction(6, '2026-03-06', 80, 'Groceries', 'Lidl'));
$repo->addTransaction(new Transaction(7, '2026-03-07', 60, 'Transport', 'Bolt'));
$repo->addTransaction(new Transaction(8, '2026-03-08', 500, 'Clothes', 'Zara'));
$repo->addTransaction(new Transaction(9, '2026-03-09', 40, 'Snacks', 'KFC'));
$repo->addTransaction(new Transaction(10, '2026-03-10', 700, 'Tech', 'Samsung'));

interface TransactionStorageInterface {

    public function addTransaction(Transaction $transaction): void;

    public function removeTransactionById(int $id): void;

    public function getAllTransactions(): array;

    public function findById(int $id): ?Transaction;
}