// Slot Machine functionality for GiftLoop Company Gifts
class SlotMachine {
    constructor(containerId, onResult) {
        this.container = document.getElementById(containerId);
        this.onResult = onResult;
        this.isSpinning = false;
        this.symbols = ['🎁', '👑', '💎', '🌟', '🎉', '🏆', '💰', '🎊'];
        this.reels = [];
        this.init();
    }

    init() {
        this.createSlotMachine();
        this.attachEvents();
    }

    createSlotMachine() {
        if (!this.container) return;

        this.container.innerHTML = `
            <div class="slot-machine-container">
                <h3 class="slot-title">
                    <i class="fas fa-crown"></i>
                    企業ギフト抽選
                    <i class="fas fa-crown"></i>
                </h3>
                <div class="slot-machine">
                    <div class="slot-reel" data-reel="0">
                        <div class="slot-symbols"></div>
                    </div>
                    <div class="slot-reel" data-reel="1">
                        <div class="slot-symbols"></div>
                    </div>
                    <div class="slot-reel" data-reel="2">
                        <div class="slot-symbols"></div>
                    </div>
                </div>
                <div class="slot-controls">
                    <button class="slot-spin-btn" id="slotSpinBtn">
                        <i class="fas fa-play"></i>
                        抽選開始！
                    </button>
                    <div class="slot-tickets">
                        <i class="fas fa-ticket-alt"></i>
                        チケット: <span id="ticketCount">0</span>
                    </div>
                </div>
                <div class="slot-result" id="slotResult"></div>
                <div class="slot-instructions">
                    <p>1日1回無料で抽選に参加できます。チケットを使って追加抽選も可能です。</p>
                </div>
            </div>
        `;

        this.populateReels();
        this.updateTicketCount();
    }

    populateReels() {
        const reels = this.container.querySelectorAll('.slot-symbols');
        reels.forEach(reel => {
            for (let i = 0; i < 20; i++) {
                const symbol = document.createElement('div');
                symbol.className = 'slot-symbol';
                symbol.textContent = this.symbols[Math.floor(Math.random() * this.symbols.length)];
                reel.appendChild(symbol);
            }
        });
    }

    attachEvents() {
        const spinBtn = this.container.querySelector('#slotSpinBtn');
        if (spinBtn) {
            spinBtn.addEventListener('click', () => this.spin());
        }
    }

    async spin() {
        if (this.isSpinning) return;

        const spinBtn = this.container.querySelector('#slotSpinBtn');
        const resultDiv = this.container.querySelector('#slotResult');
        
        // Check if user has tickets
        const userTickets = await this.getUserTickets();
        if (userTickets <= 0) {
            this.showResult('チケットが不足しています。ログインしてチケットを獲得してください。', 'error');
            return;
        }

        this.isSpinning = true;
        spinBtn.disabled = true;
        spinBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> 抽選中...';
        resultDiv.innerHTML = '';

        // Animate reels
        const reels = this.container.querySelectorAll('.slot-symbols');
        const promises = [];

        reels.forEach((reel, index) => {
            const promise = this.animateReel(reel, index);
            promises.push(promise);
        });

        try {
            // Wait for animations to complete
            await Promise.all(promises);
            
            // Get lottery result from backend
            const result = await this.getLotteryResult();
            
            // Show result
            this.showResult(result.message, result.success ? 'success' : 'fail', result.gift);
            
            // Update ticket count
            this.updateTicketCount();
            
            // Callback with result
            if (this.onResult) {
                this.onResult(result);
            }
            
        } catch (error) {
            this.showResult('抽選中にエラーが発生しました。', 'error');
        } finally {
            this.isSpinning = false;
            spinBtn.disabled = false;
            spinBtn.innerHTML = '<i class="fas fa-play"></i> もう一度抽選';
        }
    }

    animateReel(reel, index) {
        return new Promise(resolve => {
            const duration = 2000 + (index * 500); // Stagger the stopping
            const interval = 100;
            let elapsed = 0;

            const animate = () => {
                const symbolHeight = 100; // Height of each symbol
                const maxOffset = -(this.symbols.length * symbolHeight);
                const offset = Math.floor(Math.random() * this.symbols.length) * -symbolHeight;
                
                reel.style.transform = `translateY(${offset}px)`;
                
                elapsed += interval;
                if (elapsed < duration) {
                    setTimeout(animate, interval);
                } else {
                    // Final position
                    const finalOffset = Math.floor(Math.random() * this.symbols.length) * -symbolHeight;
                    reel.style.transform = `translateY(${finalOffset}px)`;
                    resolve();
                }
            };

            animate();
        });
    }

    showResult(message, type, gift = null) {
        const resultDiv = this.container.querySelector('#slotResult');
        if (!resultDiv) return;

        let resultHTML = `<div class="result-${type}">`;
        
        if (type === 'success' && gift) {
            resultHTML += `
                <div class="win-animation">
                    <i class="fas fa-trophy"></i>
                    <h4>おめでとうございます！</h4>
                    <div class="prize-info">
                        <img src="${gift.image_url || ''}" alt="${gift.title}" onerror="this.style.display='none'">
                        <h5>${gift.title}</h5>
                        <p>${gift.description}</p>
                    </div>
                </div>
            `;
        } else if (type === 'fail') {
            resultHTML += `
                <div class="lose-animation">
                    <i class="fas fa-heart-broken"></i>
                    <h4>残念...</h4>
                </div>
            `;
        } else if (type === 'error') {
            resultHTML += `
                <div class="error-animation">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h4>エラー</h4>
                </div>
            `;
        }
        
        resultHTML += `<p>${message}</p></div>`;
        resultDiv.innerHTML = resultHTML;

        // Add animation
        setTimeout(() => {
            resultDiv.classList.add('show');
        }, 100);
    }

    async getUserTickets() {
        try {
            const response = await window.giftApi?.getTicketBalance?.();
            return response?.tickets || 0;
        } catch (error) {
            return 0;
        }
    }

    async updateTicketCount() {
        const ticketCount = await this.getUserTickets();
        const ticketElement = this.container.querySelector('#ticketCount');
        if (ticketElement) {
            ticketElement.textContent = ticketCount;
        }
    }

    async getLotteryResult() {
        try {
            // This would call the backend lottery API
            const response = await window.giftApi?.participateInLottery?.();
            return response;
        } catch (error) {
            throw new Error(error.message || '抽選に失敗しました');
        }
    }
}

// Enhanced River with Company Gift Integration
class CompanyGiftRiver {
    constructor() {
        this.slotMachine = null;
        this.init();
    }

    init() {
        // Initialize slot machine if container exists
        const slotContainer = document.getElementById('companyGiftSlot');
        if (slotContainer) {
            this.slotMachine = new SlotMachine('companyGiftSlot', (result) => {
                this.handleLotteryResult(result);
            });
        }

        // Load company gifts flowing in river
        this.loadCompanyGifts();
        
        // Start company gift animation
        this.startCompanyGiftFlow();
    }

    async loadCompanyGifts() {
        try {
            const response = await window.giftApi?.getCompanyGifts?.();
            this.companyGifts = response?.gifts || [];
            this.addCompanyGiftsToRiver();
        } catch (error) {
            console.error('Failed to load company gifts:', error);
        }
    }

    addCompanyGiftsToRiver() {
        if (!this.companyGifts.length) return;

        const container = document.getElementById('giftFlowContainer');
        if (!container) return;

        // Add company gifts with special styling
        this.companyGifts.forEach((gift, index) => {
            setTimeout(() => {
                const giftElement = this.createCompanyGiftElement(gift);
                container.appendChild(giftElement);
            }, index * 3000); // Stagger appearance
        });
    }

    createCompanyGiftElement(gift) {
        const giftElement = document.createElement('div');
        giftElement.className = 'floating-gift company-gift';
        giftElement.style.cssText = `
            position: absolute;
            left: ${Math.random() * 70 + 15}%;
            animation-delay: ${Math.random() * 5}s;
            animation-duration: ${20 + Math.random() * 10}s;
        `;

        giftElement.innerHTML = `
            <div class="gift-content company-gift-content">
                <span class="company-badge">企業</span>
                <i class="fas fa-crown"></i>
                <span class="gift-name">${gift.title}</span>
                <span class="gift-category">${gift.category}</span>
                <div class="gift-glow"></div>
            </div>
        `;

        // Add click event for company gifts
        giftElement.addEventListener('click', () => {
            this.showCompanyGiftModal(gift);
        });

        return giftElement;
    }

    showCompanyGiftModal(gift) {
        // Create special modal for company gifts
        const modal = document.createElement('div');
        modal.className = 'modal company-gift-modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-crown"></i> 企業ギフト</h3>
                    <button class="close-modal"><i class="fas fa-times"></i></button>
                </div>
                <div class="modal-body">
                    <div class="company-gift-details">
                        <div class="gift-image">
                            ${gift.image_url ? 
                                `<img src="${gift.image_url}" alt="${gift.title}">` : 
                                '<i class="fas fa-crown"></i>'
                            }
                        </div>
                        <div class="gift-info">
                            <h4>${gift.title}</h4>
                            <p>${gift.description}</p>
                            <div class="gift-stats">
                                <span class="stat">
                                    <i class="fas fa-users"></i>
                                    残り: ${gift.total_quantity - gift.total_claimed}個
                                </span>
                                <span class="stat">
                                    <i class="fas fa-calendar"></i>
                                    期限: ${gift.end_date}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="lottery-info">
                        <h5><i class="fas fa-dice"></i> 抽選について</h5>
                        <p>この企業ギフトを獲得するには抽選に参加する必要があります。チケットを1枚使用します。</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" id="closeCompanyModal">閉じる</button>
                    <button class="btn-primary" id="participateLottery" data-gift-id="${gift.id}">
                        <i class="fas fa-dice"></i> 抽選に参加
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        modal.style.display = 'flex';

        // Add event listeners
        modal.querySelector('.close-modal').addEventListener('click', () => {
            modal.remove();
        });

        modal.querySelector('#closeCompanyModal').addEventListener('click', () => {
            modal.remove();
        });

        modal.querySelector('#participateLottery').addEventListener('click', () => {
            this.participateInLottery(gift.id);
            modal.remove();
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
    }

    async participateInLottery(giftId) {
        try {
            const result = await window.giftApi?.participateInCompanyGiftLottery?.(giftId);
            
            if (result.won) {
                this.showLotteryResult(true, result.gift, 'おめでとうございます！企業ギフトを獲得しました！');
                // Add notification
                window.showNotification('企業ギフトを獲得しました！', 'success');
            } else {
                this.showLotteryResult(false, null, '残念！今回は当選しませんでした。');
                window.showNotification('今回は当選しませんでした', 'info');
            }
        } catch (error) {
            this.showLotteryResult(false, null, error.message || '抽選中にエラーが発生しました');
            window.showNotification(error.message || '抽選に失敗しました', 'error');
        }
    }

    showLotteryResult(won, gift, message) {
        const resultModal = document.createElement('div');
        resultModal.className = 'modal lottery-result-modal';
        
        let content = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>${won ? '🎉 当選！' : '😢 残念'}</h3>
                </div>
                <div class="modal-body">
                    <div class="lottery-result ${won ? 'win' : 'lose'}">
                        ${won ? 
                            `<div class="win-celebration">
                                <i class="fas fa-trophy"></i>
                                <h4>おめでとうございます！</h4>
                                ${gift ? `
                                    <div class="prize-display">
                                        <img src="${gift.image_url || ''}" alt="${gift.title}" onerror="this.style.display='none'">
                                        <h5>${gift.title}</h5>
                                        <p>${gift.description}</p>
                                    </div>
                                ` : ''}
                            </div>` :
                            `<div class="lose-message">
                                <i class="fas fa-heart-broken"></i>
                                <h4>今回は残念でした</h4>
                                <p>また明日チャレンジしてください！</p>
                            </div>`
                        }
                        <p class="result-message">${message}</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn-primary" id="closeLotteryResult">閉じる</button>
                </div>
            </div>
        `;

        resultModal.innerHTML = content;
        document.body.appendChild(resultModal);
        resultModal.style.display = 'flex';

        resultModal.querySelector('#closeLotteryResult').addEventListener('click', () => {
            resultModal.remove();
        });

        // Auto close after 5 seconds
        setTimeout(() => {
            if (resultModal.parentNode) {
                resultModal.remove();
            }
        }, 5000);
    }

    startCompanyGiftFlow() {
        // Periodically add new company gifts to the river
        setInterval(() => {
            if (this.companyGifts && this.companyGifts.length > 0) {
                const randomGift = this.companyGifts[Math.floor(Math.random() * this.companyGifts.length)];
                const container = document.getElementById('giftFlowContainer');
                if (container && container.children.length < 8) {
                    const giftElement = this.createCompanyGiftElement(randomGift);
                    container.appendChild(giftElement);
                }
            }
        }, 45000); // Every 45 seconds
    }

    handleLotteryResult(result) {
        if (result.success && result.won) {
            // Add celebration effects
            this.createCelebration();
            
            // Update user stats
            if (window.updateUserStats) {
                window.updateUserStats();
            }
        }
    }

    createCelebration() {
        // Create confetti or celebration animation
        const celebration = document.createElement('div');
        celebration.className = 'celebration-overlay';
        celebration.innerHTML = `
            <div class="confetti-container">
                ${Array.from({length: 50}, () => 
                    `<div class="confetti" style="
                        left: ${Math.random() * 100}%;
                        animation-delay: ${Math.random() * 3}s;
                        background: hsl(${Math.random() * 360}, 70%, 60%);
                    "></div>`
                ).join('')}
            </div>
        `;

        document.body.appendChild(celebration);

        setTimeout(() => {
            celebration.remove();
        }, 3000);
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize company gift system if on river page
    if (document.getElementById('giftFlowContainer')) {
        new CompanyGiftRiver();
    }
});

// Export for use in other scripts
window.SlotMachine = SlotMachine;
window.CompanyGiftRiver = CompanyGiftRiver;
