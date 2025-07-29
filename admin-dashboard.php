<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* Global Styles */
        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f6f9;
            color: #333;
        }

        h1 {
            font-size: 32px;
            font-weight: 700;
            margin-top: 20px;
            color: #004d7a;
            text-align: center;
        }

        .container {
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            justify-content: flex-start;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background-color: #2c3e50;
            padding: 20px;
            position: fixed;
            height: 100%;
            top: 0;
            left: 0;
            color: white;
            font-family: 'Montserrat', sans-serif;
        }

        .sidebar h2 {
            text-align: center;
            color: #ecf0f1;
        }

        .sidebar ul {
            list-style: none;
            padding-left: 0;
        }

        .sidebar ul li {
            padding: 15px;
            margin: 5px 0;
            background-color: #34495e;
            border-radius: 5px;
            cursor: pointer;
        }

        .sidebar ul li:hover {
            background-color: #1abc9c;
        }

        /* Content */
        .content {
            margin-left: 250px;
            padding: 20px;
            flex-grow: 1;
        }

        /* Table Styling */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        th,
        td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #004d7a;
            color: white;
            font-weight: 600;
        }

        tr:hover {
            background-color: #ecf0f1;
        }

        /* Card Styles */
        .card-container {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }

        .card {
            background-color: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            flex: 1;
            margin-right: 20px;
            text-align: center;
        }

        .card:last-child {
            margin-right: 0;
        }

        .card h3 {
            font-size: 24px;
            font-weight: 600;
            color: #2980b9;
        }

        .card p {
            font-size: 16px;
            color: #555;
        }

        .card .icon {
            font-size: 40px;
            color: #2980b9;
            margin-bottom: 10px;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }

        .pagination button {
            background-color: #2980b9;
            color: white;
            border: none;
            padding: 10px 20px;
            margin: 0 5px;
            cursor: pointer;
            border-radius: 5px;
            font-size: 16px;
        }

        .pagination button:hover {
            background-color: #3498db;
        }

        .pagination button:disabled {
            background-color: #bdc3c7;
            cursor: not-allowed;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <h2>Admin Panel</h2>
            <ul>
                <li>Dashboard</li>
                <li>Orders</li>
                <li>Products</li>
                <li>Customers</li>
                <li>Reports</li>
                <li>Settings</li>
            </ul>
        </div>

        <!-- Content -->
        <div class="content">
            <h1>Admin Dashboard - Orders</h1>

            <!-- Cards for Summary Info -->
            <div class="card-container">
                <div class="card">
                    <div class="icon">💵</div>
                    <h3>Total Sales</h3>
                    <p>₹ 2,45,000</p>
                </div>
                <div class="card">
                    <div class="icon">📦</div>
                    <h3>Total Orders</h3>
                    <p>1,245</p>
                </div>
                <div class="card">
                    <div class="icon">👨‍👩‍👧‍👦</div>
                    <h3>Active Customers</h3>
                    <p>234</p>
                </div>
            </div>

            <!-- Orders Table -->
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Payment ID</th>
                        <th>Amount</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody id="orders-body">
                    <!-- Data will be inserted here -->
                </tbody>
            </table>

            <!-- Pagination -->
            <div id="pagination" class="pagination"></div>
        </div>
    </div>

    <script>
        // Fetch orders from the backend
        fetch('http://localhost:3000/get-orders')
            .then(response => response.json())
            .then(data => {
                const ordersBody = document.getElementById('orders-body');
                const pagination = document.getElementById('pagination');

                if (data.status === "success") {
                    // Clear any existing data in case of re-fetch
                    ordersBody.innerHTML = '';

                    // Loop through the orders and insert rows into the table
                    data.orders.forEach(order => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${order.order_id}</td>
                            <td>${order.payment_id}</td>
                            <td>₹${order.amount}</td>
                            <td>${order.created_at_date}</td>
                        `;
                        ordersBody.appendChild(row);
                    });

                    // Pagination (optional, for larger data sets)
                    if (data.orders.length > 10) {
                        const totalPages = Math.ceil(data.orders.length / 10);
                        for (let i = 1; i <= totalPages; i++) {
                            const button = document.createElement('button');
                            button.textContent = i;
                            button.onclick = () => loadPage(i, data.orders);
                            pagination.appendChild(button);
                        }
                    }

                } else {
                    alert("Error fetching orders: " + data.message);
                }
            })
            .catch(error => {
                console.error("Error fetching data:", error);
                alert("Error fetching orders");
            });

        // Pagination functionality
        function loadPage(pageNumber, allOrders) {
            const ordersBody = document.getElementById('orders-body');
            ordersBody.innerHTML = '';

            const pageSize = 10;
            const startIndex = (pageNumber - 1) * pageSize;
            const endIndex = startIndex + pageSize;
            const pageOrders = allOrders.slice(startIndex, endIndex);

            pageOrders.forEach(order => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${order.order_id}</td>
                    <td>${order.payment_id}</td>
                    <td>₹${order.amount}</td>
                    <td>${order.created_at_date}</td>
                `;
                ordersBody.appendChild(row);
            });
        }
    </script>
</body>

</html>
