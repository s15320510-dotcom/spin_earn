// Spin wheel functionality
document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('wheelCanvas');
    const ctx = canvas.getContext('2d');
    const spinButton = document.getElementById('spinButton');
    const resultMessage = document.getElementById('resultMessage');
    
    // Wheel configuration
    const segments = [
        { points: 10, color: '#FF6384' },
        { points: 20, color: '#36A2EB' },
        { points: 30, color: '#FFCE56' },
        { points: 40, color: '#4BC0C0' },
        { points: 50, color: '#9966FF' },
        { points: 60, color: '#FF9F40' },
        { points: 70, color: '#8AC926' },
        { points: 80, color: '#1982C4' },
        { points: 90, color: '#6A4C93' },
        { points: 100, color: '#F15BB5' }
    ];
    
    const centerX = canvas.width / 2;
    const centerY = canvas.height / 2;
    const radius = Math.min(centerX, centerY) - 10;
    
    let rotation = 0;
    let spinning = false;
    
    // Draw the wheel
    function drawWheel() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        const segmentAngle = (2 * Math.PI) / segments.length;
        
        // Draw segments
        for (let i = 0; i < segments.length; i++) {
            const startAngle = i * segmentAngle + rotation;
            const endAngle = (i + 1) * segmentAngle + rotation;
            
            // Draw segment
            ctx.beginPath();
            ctx.moveTo(centerX, centerY);
            ctx.arc(centerX, centerY, radius, startAngle, endAngle);
            ctx.closePath();
            ctx.fillStyle = segments[i].color;
            ctx.fill();
            ctx.stroke();
            
            // Draw text
            ctx.save();
            ctx.translate(centerX, centerY);
            ctx.rotate(startAngle + segmentAngle / 2);
            ctx.textAlign = 'right';
            ctx.fillStyle = 'white';
            ctx.font = 'bold 16px Arial';
            ctx.fillText(segments[i].points + ' pts', radius - 10, 5);
            ctx.restore();
        }
        
        // Draw center circle
        ctx.beginPath();
        ctx.arc(centerX, centerY, 20, 0, 2 * Math.PI);
        ctx.fillStyle = '#333';
        ctx.fill();
        ctx.stroke();
        
        // Draw pointer
        ctx.beginPath();
        ctx.moveTo(centerX, centerY - radius - 10);
        ctx.lineTo(centerX - 10, centerY - radius + 10);
        ctx.lineTo(centerX + 10, centerY - radius + 10);
        ctx.closePath();
        ctx.fillStyle = '#FF0000';
        ctx.fill();
    }
    
    // Spin the wheel
    function spinWheel() {
        if (spinning) return;
        
        spinning = true;
        spinButton.disabled = true;
        resultMessage.textContent = '';
        
        // Send request to server to spin
        const formData = new FormData();
        formData.append('action', 'spin');
        
        fetch('actions.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Calculate rotation to land on the winning segment
                const winningSegmentIndex = segments.findIndex(s => s.points === data.points);
                const segmentAngle = (2 * Math.PI) / segments.length;
                const targetRotation = (Math.PI / 2) - (winningSegmentIndex * segmentAngle) - (segmentAngle / 2);
                
                // Add multiple rotations for visual effect
                const fullRotations = 5 * 2 * Math.PI;
                const finalRotation = fullRotations + targetRotation;
                
                // Animate the spin
                animateSpin(finalRotation, data);
            } else {
                resultMessage.innerHTML = `<div class="alert alert-error">${data.message}</div>`;
                spinning = false;
                spinButton.disabled = false;
            }
        })
        .catch(error => {
            resultMessage.innerHTML = '<div class="alert alert-error">An error occurred. Please try again.</div>';
            spinning = false;
            spinButton.disabled = false;
        });
    }
    
    // Animate the spin
    function animateSpin(targetRotation, data) {
        const startTime = Date.now();
        const duration = 4000; // 4 seconds
        const startRotation = rotation;
        const rotationDifference = targetRotation - startRotation;
        
        function animate() {
            const elapsed = Date.now() - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            // Ease out function
            const ease = 1 - Math.pow(1 - progress, 3);
            rotation = startRotation + rotationDifference * ease;
            
            drawWheel();
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                // Spin finished
                spinning = false;
                spinButton.disabled = false;
                
                // Show result
                resultMessage.innerHTML = `
                    <div class="alert alert-success">
                        <strong>${data.message}</strong><br>
                        Total Points: ${data.total_points}<br>
                        Spins Left: ${data.spins_left}
                    </div>
                `;
                
                // Create confetti effect for wins
                if (typeof createConfetti === 'function') {
                    createConfetti();
                }
                
                // Update points display in the header
                if (document.querySelector('.points-value')) {
                    document.querySelector('.points-value').textContent = data.total_points;
                    const worth = (data.total_points * 0.01).toFixed(2);
                    document.querySelector('.points-worth').textContent = `Worth: ₹${worth}`;
                    document.querySelector('.spins-left').textContent = `Spins Left Today: ${data.spins_left}/10`;
                }
                
                // Update points in withdrawal section if function exists
                if (typeof updatePointsAfterSpin === 'function') {
                    updatePointsAfterSpin(data.total_points);
                }
            }
        }
        
        animate();
    }
    
    // Event listener for spin button
    spinButton.addEventListener('click', spinWheel);
    
    // Initial draw
    drawWheel();
});