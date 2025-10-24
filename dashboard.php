<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $conn->prepare("SELECT u.*, s.spins_used, s.last_spin_date FROM users u LEFT JOIN spins s ON u.id = s.user_id WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// If no spins record exists, create one
if ($user && is_null($user['spins_used'])) {
    $stmt = $conn->prepare("INSERT INTO spins (user_id, spins_used) VALUES (?, 0)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user['spins_used'] = 0;
    $user['last_spin_date'] = null;
}

// Check if user has referral code
if ($user && empty($user['referral_code'])) {
    $referral_code = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
    $stmt = $conn->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
    $stmt->bind_param("si", $referral_code, $user_id);
    $stmt->execute();
    $user['referral_code'] = $referral_code;
}

// If user data couldn't be fetched, redirect to login
if (!$user) {
    header("Location: login.php");
    exit();
}

// Reset spins if it's a new day
$today = date('Y-m-d');
if ($user['last_spin_date'] != $today) {
    $stmt = $conn->prepare("UPDATE spins SET spins_used = 0, last_spin_date = ? WHERE user_id = ?");
    $stmt->bind_param("si", $today, $user_id);
    $stmt->execute();
    $user['spins_used'] = 0;
    $user['last_spin_date'] = $today;
}

// Get today's earnings
$today_earnings = 0;
$stmt = $conn->prepare("SELECT SUM(points_earned) as total FROM transactions WHERE user_id = ? AND transaction_type = 'spin_win' AND DATE(created_at) = CURDATE()");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $today_earnings = $row['total'] ?? 0;
}

// Get referral earnings
$referral_earnings = 0;
$stmt = $conn->prepare("SELECT SUM(points_earned) as total FROM transactions WHERE user_id = ? AND transaction_type = 'referral'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $referral_earnings = $row['total'] ?? 0;
}

// Get withdrawal history
$stmt = $conn->prepare("SELECT * FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$withdrawal_history = $stmt->get_result();

// Get recent transactions
$stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_transactions = $stmt->get_result();

// Check if user has claimed daily bonus today
$stmt = $conn->prepare("SELECT COUNT(*) as claimed FROM daily_bonuses WHERE user_id = ? AND DATE(claimed_at) = CURDATE()");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bonus_result = $stmt->get_result();
$bonus_claimed = $bonus_result->fetch_assoc()['claimed'] > 0;

// Check today's withdrawals
$stmt = $conn->prepare("SELECT COUNT(*) as withdrawals FROM withdrawals WHERE user_id = ? AND DATE(created_at) = CURDATE()");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$withdrawal_result = $stmt->get_result();
$withdrawals_today = $withdrawal_result->fetch_assoc()['withdrawals'];

$spins_left = $daily_spins - (isset($user['spins_used']) ? $user['spins_used'] : 0);
$referral_link = "http://" . $_SERVER['HTTP_HOST'] . "/register.php?ref=" . (isset($user['referral_code']) ? $user['referral_code'] : '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Spin & Earn</title>
    <link rel="stylesheet" href="professional_style.css">
</head>
<body>
    <div class="dashboard">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="container">
                <h1>Spin & Earn</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($user['username']); ?>!</span>
                    <a href="logout.php" class="btn btn-sm">Logout</a>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <div class="container">
            <!-- Points Display -->
            <div class="points-card">
                <h2>Your Points</h2>
                <div class="points-display">
                    <span class="points-value"><?php echo isset($user['points']) ? $user['points'] : 0; ?></span>
                    <span class="points-label">Points</span>
                </div>
                <div class="points-worth">
                    Worth: ₹<?php echo number_format((isset($user['points']) ? $user['points'] : 0) * $point_value, 2); ?>
                </div>
                <div class="spins-left">
                    Spins Left Today: <?php echo max(0, isset($spins_left) ? $spins_left : $daily_spins); ?>/<?php echo $daily_spins; ?>
                </div>
            </div>

            <!-- Navigation Menu -->
            <nav class="dashboard-nav">
                <ul>
                    <li class="active"><a href="#spin-wheel">Spin Wheel</a></li>
                    <li><a href="#daily-bonus">Daily Bonus</a></li>
                    <li><a href="#referral">Referral Program</a></li>
                    <li><a href="#withdraw">Withdraw</a></li>
                    <li><a href="#history">History</a></li>
                </ul>
            </nav>

            <!-- Spin Wheel Section -->
            <section id="spin-wheel" class="card">
                <h2>Spin & Win</h2>
                <div class="wheel-container">
                    <canvas id="wheelCanvas" width="300" height="300"></canvas>
                    <button id="spinButton" class="btn btn-primary spin-btn" <?php echo ($spins_left <= 0) ? 'disabled' : ''; ?>>
                        SPIN NOW
                    </button>
                </div>
                <div id="resultMessage" class="result-message"></div>
            </section>

            <!-- Daily Bonus Section -->
            <section id="daily-bonus" class="card" style="display:none;">
                <h2>Daily Bonus</h2>
                <div class="bonus-info">
                    <p>Claim your daily bonus! You can earn between <?php echo $daily_bonus_min; ?> and <?php echo $daily_bonus_max; ?> points each day.</p>
                    
                    <?php if ($bonus_claimed): ?>
                        <div class="alert alert-info">
                            <p>You have already claimed your daily bonus today!</p>
                            <p>Next bonus available in: <span id="bonusCountdown"></span></p>
                        </div>
                    <?php else: ?>
                        <button id="claimBonusBtn" class="btn btn-primary btn-lg">CLAIM DAILY BONUS</button>
                        <div id="bonusResult" class="result-message"></div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Referral Section -->
            <section id="referral" class="card" style="display:none;">
                <h2>Referral Program</h2>
                <p>Earn <?php echo $referral_points; ?> points for each friend you refer!</p>
                <div class="referral-info">
                    <p>Your Referral Code: <strong><?php echo $user['referral_code']; ?></strong></p>
                    <p>Share this link:</p>
                    <div class="referral-link">
                        <input type="text" id="referralLink" value="<?php echo $referral_link; ?>" readonly>
                        <button onclick="copyToClipboard()" class="btn btn-sm">Copy</button>
                    </div>
                </div>
            </section>

            <!-- Withdraw Section -->
            <section id="withdraw" class="card" style="display:none;">
                <h2>Withdraw Points</h2>
                <div id="withdrawContent">
                    <!-- Content will be loaded dynamically -->
                </div>
            </section>

            <!-- History Section -->
            <section id="history" class="card" style="display:none;">
                <h2>Earnings & Withdrawal History</h2>
                
                <!-- Today's Earnings -->
                <div class="history-summary">
                    <h3>Today's Earnings</h3>
                    <div class="earning-stats">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $today_earnings; ?></div>
                            <div class="stat-label">Points from Spins</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $referral_earnings; ?></div>
                            <div class="stat-label">Points from Referrals</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $today_earnings + $referral_earnings; ?></div>
                            <div class="stat-label">Total Points Earned</div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Transactions -->
                <div class="history-section">
                    <h3>Recent Transactions</h3>
                    <?php if ($recent_transactions->num_rows > 0): ?>
                        <div class="history-table">
                            <div class="history-header">
                                <div class="history-cell">Date</div>
                                <div class="history-cell">Type</div>
                                <div class="history-cell">Points</div>
                                <div class="history-cell">Amount</div>
                            </div>
                            <?php while ($transaction = $recent_transactions->fetch_assoc()): ?>
                                <div class="history-row">
                                    <div class="history-cell"><?php echo date('d M, H:i', strtotime($transaction['created_at'])); ?></div>
                                    <div class="history-cell"><?php echo ucfirst(str_replace('_', ' ', $transaction['transaction_type'])); ?></div>
                                    <div class="history-cell">
                                        <?php if ($transaction['points_earned'] > 0): ?>
                                            +<?php echo $transaction['points_earned']; ?>
                                        <?php elseif ($transaction['points_deducted'] > 0): ?>
                                            -<?php echo $transaction['points_deducted']; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="history-cell">₹<?php echo number_format($transaction['amount'], 2); ?></div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p>No transactions yet.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Withdrawal History -->
                <div class="history-section">
                    <h3>Withdrawal History</h3>
                    <?php if ($withdrawal_history->num_rows > 0): ?>
                        <div class="history-table">
                            <div class="history-header">
                                <div class="history-cell">Date</div>
                                <div class="history-cell">Points</div>
                                <div class="history-cell">Amount</div>
                                <div class="history-cell">Status</div>
                            </div>
                            <?php while ($withdrawal = $withdrawal_history->fetch_assoc()): ?>
                                <div class="history-row">
                                    <div class="history-cell"><?php echo date('d M, H:i', strtotime($withdrawal['created_at'])); ?></div>
                                    <div class="history-cell"><?php echo $withdrawal['points']; ?></div>
                                    <div class="history-cell">₹<?php echo number_format($withdrawal['amount'], 2); ?></div>
                                    <div class="history-cell">
                                        <span class="status status-<?php echo $withdrawal['status']; ?>">
                                            <?php echo ucfirst($withdrawal['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p>No withdrawals yet.</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        // Current user points (updated after spins)
        let currentUserPoints = <?php echo isset($user['points']) ? $user['points'] : 0; ?>;
        
        // Navigation handling
        document.querySelectorAll('.dashboard-nav a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const target = this.getAttribute('href');
                
                // Hide all sections
                document.querySelectorAll('section.card').forEach(section => {
                    section.style.display = 'none';
                });
                
                // Show target section
                document.querySelector(target).style.display = 'block';
                
                // Update active nav item
                document.querySelectorAll('.dashboard-nav li').forEach(li => {
                    li.classList.remove('active');
                });
                this.parentElement.classList.add('active');
                
                // Load withdrawal content when navigating to withdraw section
                if (target === '#withdraw') {
                    loadWithdrawContent();
                }
                
                // Load history data when navigating to history section
                if (target === '#history') {
                    loadHistoryData();
                }
                
                // Start countdown when navigating to daily bonus section
                if (target === '#daily-bonus' && <?php echo $bonus_claimed ? 'true' : 'false'; ?>) {
                    startCountdown();
                }
            });
        });

        // Copy referral link to clipboard
        function copyToClipboard() {
            const referralLink = document.getElementById('referralLink');
            referralLink.select();
            document.execCommand('copy');
            alert('Referral link copied to clipboard!');
        }

        // Calculate withdrawal amount
        function updateWithdrawalAmount() {
            const pointsInput = document.getElementById('points');
            if (pointsInput) {
                const points = parseInt(pointsInput.value) || 0;
                const amount = (points * <?php echo $point_value; ?>).toFixed(2);
                const amountValue = document.getElementById('amountValue');
                if (amountValue) {
                    amountValue.textContent = amount;
                }
            }
        }

        // Handle points input change
        document.addEventListener('input', function(e) {
            if (e.target.id === 'points') {
                updateWithdrawalAmount();
            }
        });

        // Handle withdrawal form submission
        document.addEventListener('submit', function(e) {
            if (e.target.id === 'withdrawForm') {
                e.preventDefault();
                
                const formData = new FormData(e.target);
                formData.append('action', 'withdraw');
                
                fetch('actions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    const resultDiv = document.getElementById('withdrawResult');
                    if (data.success) {
                        resultDiv.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                        // Update current points
                        currentUserPoints = data.total_points;
                        // Update points display
                        updatePointsDisplay();
                        // Reload withdrawal content
                        loadWithdrawContent();
                        // Update history if visible
                        if (document.querySelector('#history').style.display === 'block') {
                            loadHistoryData();
                        }
                        // Clear form
                        e.target.reset();
                    } else {
                        resultDiv.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                    }
                });
            }
        });

        // Update points display in header
        function updatePointsDisplay() {
            const pointsValue = document.querySelector('.points-value');
            const pointsWorth = document.querySelector('.points-worth');
            
            if (pointsValue) {
                pointsValue.textContent = currentUserPoints;
            }
            
            if (pointsWorth) {
                const worth = (currentUserPoints * <?php echo $point_value; ?>).toFixed(2);
                pointsWorth.textContent = 'Worth: ₹' + worth;
            }
        }

        // Load withdrawal content dynamically
        function loadWithdrawContent() {
            const withdrawContent = document.getElementById('withdrawContent');
            
            if (currentUserPoints >= <?php echo $min_withdrawal_points; ?>) {
                withdrawContent.innerHTML = `
                    <form id="withdrawForm">
                        <div class="form-group">
                            <label for="upi_id">UPI ID</label>
                            <input type="text" id="upi_id" name="upi_id" placeholder="yourname@upi" required>
                        </div>
                        <div class="form-group">
                            <label for="points">Points to Withdraw (Min: <?php echo $min_withdrawal_points; ?>)</label>
                            <input type="number" id="points" name="points" min="<?php echo $min_withdrawal_points; ?>" max="${currentUserPoints}" required>
                            <small>Worth: ₹<span id="amountValue">0.00</span></small>
                        </div>
                        <button type="submit" class="btn btn-primary">Request Withdrawal</button>
                    </form>
                    <div id="withdrawResult"></div>
                `;
            } else {
                withdrawContent.innerHTML = `
                    <p>You need at least <?php echo $min_withdrawal_points; ?> points to withdraw. Current points: ${currentUserPoints}</p>
                `;
            }
        }

        // Update points after successful spin
        function updatePointsAfterSpin(newPoints) {
            currentUserPoints = newPoints;
            updatePointsDisplay();
            // Update history section if it's visible
            if (document.querySelector('#history').style.display === 'block') {
                loadHistoryData();
            }
        }
        
        // Load history data dynamically
        function loadHistoryData() {
            fetch('history_api.php?action=get_history')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateEarningsSummary(data);
                    updateTransactionsTable(data.recent_transactions);
                    updateWithdrawalsTable(data.withdrawal_history);
                }
            })
            .catch(error => {
                console.error('Error loading history data:', error);
            });
        }
        
        // Update earnings summary
        function updateEarningsSummary(data) {
            document.querySelector('.stat-value:nth-child(1)').textContent = data.today_earnings;
            document.querySelector('.stat-value:nth-child(2)').textContent = data.referral_earnings;
            document.querySelector('.stat-value:nth-child(3)').textContent = data.total_earnings;
        }
        
        // Update transactions table
        function updateTransactionsTable(transactions) {
            const transactionsContainer = document.querySelector('.history-section:first-child .history-table');
            if (transactionsContainer) {
                let html = `
                    <div class="history-header">
                        <div class="history-cell">Date</div>
                        <div class="history-cell">Type</div>
                        <div class="history-cell">Points</div>
                        <div class="history-cell">Amount</div>
                    </div>
                `;
                                
                if (transactions.length > 0) {
                    transactions.forEach(transaction => {
                        const points = transaction.points_earned > 0 ? 
                            `+${transaction.points_earned}` : 
                            `-${transaction.points_deducted}`;
                                        
                        html += `
                            <div class="history-row">
                                <div class="history-cell">${formatDate(transaction.created_at)}</div>
                                <div class="history-cell">${formatTransactionType(transaction.transaction_type)}</div>
                                <div class="history-cell">${points}</div>
                                <div class="history-cell">₹${parseFloat(transaction.amount).toFixed(2)}</div>
                            </div>
                        `;
                    });
                } else {
                    html += `<div class="history-row"><div class="history-cell" colspan="4">No transactions yet.</div></div>`;
                }
                                
                transactionsContainer.innerHTML = html;
            }
        }
        
        // Update withdrawals table
        function updateWithdrawalsTable(withdrawals) {
            const withdrawalsContainer = document.querySelectorAll('.history-section')[1].querySelector('.history-table');
            if (withdrawalsContainer) {
                let html = `
                    <div class="history-header">
                        <div class="history-cell">Date</div>
                        <div class="history-cell">Points</div>
                        <div class="history-cell">Amount</div>
                        <div class="history-cell">Status</div>
                    </div>
                `;
                                
                if (withdrawals.length > 0) {
                    withdrawals.forEach(withdrawal => {
                        html += `
                            <div class="history-row">
                                <div class="history-cell">${formatDate(withdrawal.created_at)}</div>
                                <div class="history-cell">${withdrawal.points}</div>
                                <div class="history-cell">₹${parseFloat(withdrawal.amount).toFixed(2)}</div>
                                <div class="history-cell">
                                    <span class="status status-${withdrawal.status}">
                                        ${formatStatus(withdrawal.status)}
                                    </span>
                                </div>
                            </div>
                        `;
                    });
                } else {
                    html += `<div class="history-row"><div class="history-cell" colspan="4">No withdrawals yet.</div></div>`;
                }
                                
                withdrawalsContainer.innerHTML = html;
            }
        }
        
        // Format date for display
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { 
                day: '2-digit', 
                month: 'short', 
                hour: '2-digit', 
                minute: '2-digit' 
            });
        }
        
        // Format transaction type
        function formatTransactionType(type) {
            return type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
        }
        
        // Format status
        function formatStatus(status) {
            return status.charAt(0).toUpperCase() + status.slice(1);
        }
        
        // Handle daily bonus claim
        document.addEventListener('click', function(e) {
            if (e.target.id === 'claimBonusBtn') {
                e.preventDefault();
                
                const button = e.target;
                const originalText = button.textContent;
                button.disabled = true;
                button.textContent = 'Claiming...';
                
                const formData = new FormData();
                formData.append('action', 'claim_bonus');
                
                fetch('bonus_api.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    const resultDiv = document.getElementById('bonusResult');
                    if (data.success) {
                        resultDiv.innerHTML = `<div class="alert alert-success">${data.message}</div>`;
                        // Update current points
                        currentUserPoints = data.total_points;
                        // Update points display
                        updatePointsDisplay();
                        // Update history if visible
                        if (document.querySelector('#history').style.display === 'block') {
                            loadHistoryData();
                        }
                        // Show claimed message
                        setTimeout(() => {
                            document.querySelector('.bonus-info').innerHTML = `
                                <div class="alert alert-info">
                                    <p>You have already claimed your daily bonus today!</p>
                                    <p>Next bonus available in: <span id="bonusCountdown"></span></p>
                                </div>
                            `;
                            startCountdown();
                        }, 3000);
                    } else {
                        resultDiv.innerHTML = `<div class="alert alert-error">${data.message}</div>`;
                        button.disabled = false;
                        button.textContent = originalText;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    const resultDiv = document.getElementById('bonusResult');
                    resultDiv.innerHTML = '<div class="alert alert-error">An error occurred. Please try again.</div>';
                    button.disabled = false;
                    button.textContent = originalText;
                });
            }
        });
        
        // Start countdown for next bonus
        function startCountdown() {
            // Set the target time to next midnight
            const now = new Date();
            const target = new Date(now);
            target.setDate(target.getDate() + 1);
            target.setHours(0, 0, 0, 0);
            
            const countdownElement = document.getElementById('bonusCountdown');
            
            function updateCountdown() {
                const now = new Date();
                const diff = target - now;
                
                if (diff <= 0) {
                    countdownElement.textContent = 'Available now!';
                    return;
                }
                
                const hours = Math.floor(diff / (1000 * 60 * 60));
                const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((diff % (1000 * 60)) / 1000);
                
                countdownElement.textContent = 
                    `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            }
            
            updateCountdown();
            setInterval(updateCountdown, 1000);
        }
        
        // Start countdown if bonus already claimed
        <?php if ($bonus_claimed): ?>
        document.addEventListener('DOMContentLoaded', function() {
            startCountdown();
        });
        <?php endif; ?>
        // Create confetti effect for wins
        function createConfetti() {
            const colors = ['#ff0000', '#00ff00', '#0000ff', '#ffff00', '#ff00ff', '#00ffff'];
            const container = document.body;
            
            for (let i = 0; i < 100; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + 'vw';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.animationDuration = (Math.random() * 3 + 2) + 's';
                confetti.style.width = (Math.random() * 10 + 5) + 'px';
                confetti.style.height = (Math.random() * 10 + 5) + 'px';
                
                container.appendChild(confetti);
                
                // Remove confetti after animation completes
                setTimeout(() => {
                    confetti.remove();
                }, 5000);
            }
        }
        
        // Add loading indicator to buttons
        function showLoading(button) {
            const originalHTML = button.innerHTML;
            button.innerHTML = '<span class="loading"></span> Processing...';
            button.disabled = true;
            return originalHTML;
        }
        
        // Remove loading indicator from buttons
        function hideLoading(button, originalHTML) {
            button.innerHTML = originalHTML;
            button.disabled = false;
        }
        
        // Enhanced spin button effect
        document.getElementById('spinButton').addEventListener('click', function() {
            // Add spin animation class
            this.classList.add('spinning');
            
            // Remove after animation completes
            setTimeout(() => {
                this.classList.remove('spinning');
            }, 1000);
        });
        
        // Enhanced copy to clipboard with visual feedback
        function copyToClipboard() {
            const referralLink = document.getElementById('referralLink');
            referralLink.select();
            document.execCommand('copy');
            
            // Show visual feedback
            const originalValue = referralLink.value;
            referralLink.value = 'Copied to clipboard!';
            
            setTimeout(() => {
                referralLink.value = originalValue;
            }, 2000);
        }
        
        // Add hover effects to cards
        document.querySelectorAll('.card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
        
        // Add ripple effect to buttons
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                ripple.classList.add('ripple');
                
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });
    </script>
</body>
</html>