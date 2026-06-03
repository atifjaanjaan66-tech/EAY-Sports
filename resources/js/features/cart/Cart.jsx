import { useEffect, useState } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { X, Minus, Plus, Trash2, ShoppingBag, ArrowRight } from 'lucide-react'
import { COLORS, BTN, GRADIENTS } from '../../config/theme'
import { useSelector, useDispatch } from 'react-redux'
import { removeItem, updateQty, checkoutOrder } from '../../store/cartSlice'
import { router } from '@inertiajs/react'
import toast from 'react-hot-toast'

export const Cart = ({ isOpen, onClose }) => {
  const dispatch = useDispatch()
  const items = useSelector((state) => state.cart.items) || []
  const { isAuthenticated } = useSelector((state) => state.auth)
  const { isCheckingOut } = useSelector((state) => state.cart)

  // Checkout Form States
  const [showCheckoutForm, setShowCheckoutForm] = useState(false)
  const [address, setAddress] = useState('')
  const [phone, setPhone] = useState('')
  const [paymentMethod] = useState('Cash on Delivery')

  // Coupon States
  const [couponCode, setCouponCode] = useState('')
  const [appliedCoupon, setAppliedCoupon] = useState(null) // { code, discount, isAuto }
  const [couponError, setCouponError] = useState('')
  const [autoCouponBanner, setAutoCouponBanner] = useState('')
  const [isApplying, setIsApplying] = useState(false)

  // Fetch B2B partner info if any
  const isDealer = AuthGuardIsDealer(); // We will implement or detect based on store state.
  // Actually, we can check if Auth user role/email corresponds to a dealer, or let's read storefront B2B auth indicator.
  // Let's get dealer context from Redux state or window variables if present!

  useEffect(() => {
    if (isOpen) {
      document.documentElement.classList.add('lenis-stopped')
      document.body.style.overflow = 'hidden'
    } else {
      document.documentElement.classList.remove('lenis-stopped')
      document.body.style.overflow = ''
      // Reset checkout states on close
      setShowCheckoutForm(false)
      setAddress('')
      setPhone('')
      setCouponCode('')
      setAppliedCoupon(null)
      setCouponError('')
      setAutoCouponBanner('')
    }
    return () => {
      document.documentElement.classList.remove('lenis-stopped')
      document.body.style.overflow = ''
    }
  }, [isOpen])

  const subtotal = items.reduce((s, i) => s + i.price * i.qty, 0)

  // Fetch Auto Coupons on open or subtotal change
  useEffect(() => {
    if (isOpen && subtotal > 0 && !appliedCoupon) {
      fetch(`/api/auto-coupons?cart_total=${subtotal}`)
        .then(res => res.json())
        .then(data => {
          if (data.success && data.coupon_code) {
            setAppliedCoupon({
              code: data.coupon_code,
              discount: data.discount_amount,
              isAuto: true
            })
            setAutoCouponBanner(data.message)
          }
        })
        .catch(err => console.error('Error fetching auto coupons:', err))
    }
  }, [isOpen, subtotal])

  const handleApplyCoupon = (e) => {
    if (e) e.preventDefault()
    if (!couponCode.trim()) return

    setCouponError('')
    setIsApplying(true)

    fetch('/api/apply-coupon', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      body: JSON.stringify({
        code: couponCode,
        cart_total: subtotal
      })
    })
      .then(res => res.json())
      .then(data => {
        setIsApplying(false)
        if (data.success) {
          setAppliedCoupon({
            code: data.coupon_code,
            discount: data.discount_amount,
            isAuto: false
          })
          setAutoCouponBanner('')
          toast.success(data.message || 'Coupon applied successfully!', { icon: '🏷️' })
        } else {
          setCouponError(data.message || 'Failed to apply coupon.')
        }
      })
      .catch(err => {
        setIsApplying(false);
        setCouponError('Invalid coupon code or validation error.');
      })
  }

  const handleRemoveCoupon = () => {
    setAppliedCoupon(null)
    setCouponCode('')
    setCouponError('')
    setAutoCouponBanner('')
    toast.success('Coupon removed.')
  }

  // Detect B2B Dealer context
  function AuthGuardIsDealer() {
    const authState = useSelector((state) => state.auth)
    // Check if user name or structure indicates a dealer/B2B context
    return authState?.user?.last_name === 'B2B Partner' || window.location.pathname.startsWith('/dealer');
  }

  const discount = appliedCoupon ? appliedCoupon.discount : 0
  const discountedSubtotal = Math.max(0, subtotal - discount)
  const shipping = items.length > 0 ? (discountedSubtotal > 100 ? 0 : 15.0) : 0
  const tax = discountedSubtotal * 0.08
  const total = discountedSubtotal + shipping + tax

  const handleUpdateQty = (uniqueKey, currentQty, increment) => {
    const newQty = currentQty + (increment ? 1 : -1)
    if (newQty < 1) {
      dispatch(removeItem(uniqueKey))
      toast.success('Item removed from cart')
    } else {
      dispatch(updateQty({ uniqueKey, qty: newQty }))
    }
  }

  const handleRemoveItem = (uniqueKey) => {
    dispatch(removeItem(uniqueKey))
    toast.success('Item removed from cart')
  }

  const handleCheckout = () => {
    if (!isAuthenticated) {
      toast.error('Please sign in to complete checkout!', { icon: '🔐' })
      onClose()
      router.visit('/auth')
      return
    }
    
    // Switch to shipping address form
    setShowCheckoutForm(true)
  }

  const handlePlaceOrder = (e) => {
    if (e) e.preventDefault()

    if (!address.trim()) {
      toast.error('Please enter your shipping address')
      return
    }

    if (!phone.trim()) {
      toast.error('Please enter your phone number')
      return
    }

    const toastId = toast.loading('Processing order...')

    dispatch(checkoutOrder({
      items,
      subtotal,
      shipping,
      tax,
      total,
      shipping_address: address,
      phone: phone,
      payment_method: paymentMethod,
      coupon_code: appliedCoupon ? appliedCoupon.code : null
    }))
      .unwrap()
      .then((data) => {
        toast.success(data.message || 'Order placed successfully!', { id: toastId, icon: '🎉' })
        setShowCheckoutForm(false)
        setAddress('')
        setPhone('')
        onClose()
        router.visit('/')
      })
      .catch((err) => {
        toast.error(err || 'Failed to place order. Please try again.', { id: toastId })
      })
  }

  return (
    <AnimatePresence>
      {isOpen && (
        <>
          {/* Backdrop */}
          <motion.div
            key="cart-backdrop"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={onClose}
            className="fixed inset-0 bg-black/20 backdrop-blur-sm z-[2050]"
          />

          {/* Slide-in Panel */}
          <motion.aside
            key="cart-panel"
            initial={{ x: '100%' }}
            animate={{ x: 0 }}
            exit={{ x: '100%' }}
            transition={{ type: 'spring', stiffness: 300, damping: 30 }}
            className="fixed top-0 right-0 h-full w-full max-w-[480px] bg-white z-[2100] flex flex-col shadow-2xl shadow-indigo-100/50"
          >
            {/* Header */}
            <div className="flex items-center justify-between px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-[#4F46E5]/5 to-[#7C3AED]/5">
              <div>
                <h2 className="text-2xl text-slate-800">{showCheckoutForm ? 'Checkout Details' : 'Shopping Cart'}</h2>
                <p className="text-sm text-slate-400 mt-0.5">
                  {items.length} item{items.length !== 1 ? 's' : ''} in your cart
                </p>
              </div>
              <button
                onClick={onClose}
                className="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-500 hover:bg-red-50 hover:text-red-500 transition-all"
              >
                <X size={20} />
              </button>
            </div>

            {/* Auto Coupon Banner */}
            {autoCouponBanner && (
              <div className="bg-emerald-50 border-b border-emerald-200 px-6 py-3 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-inner">
                <span className="flex items-center gap-1.5">
                  <span className="text-base">🎉</span> {autoCouponBanner}
                </span>
                <button 
                  type="button" 
                  onClick={handleRemoveCoupon} 
                  className="text-emerald-500 hover:text-emerald-700 w-5 h-5 rounded-full flex items-center justify-center hover:bg-emerald-100/50 font-bold transition-all"
                >
                  <X size={12} />
                </button>
              </div>
            )}

            {/* Items or Checkout Form */}
            <div 
              className="flex-1 overflow-y-auto px-6 py-4 space-y-4 overscroll-contain custom-scrollbar"
              data-lenis-prevent
            >
              {showCheckoutForm ? (
                <motion.form 
                  onSubmit={handlePlaceOrder}
                  initial={{ opacity: 0, y: 10 }}
                  animate={{ opacity: 1, y: 0 }}
                  className="space-y-5"
                >
                  <div className="bg-indigo-50/50 p-4 rounded-xl border border-indigo-100/50 mb-2">
                    <h3 className="text-xs font-bold text-indigo-900 uppercase tracking-wider mb-1">Delivery Details</h3>
                    <p className="text-xs text-indigo-700/80 leading-relaxed">
                      Please enter your shipping address and contact details to proceed with Cash on Delivery payment.
                    </p>
                  </div>

                  {/* Shipping Address */}
                  <div className="flex flex-col gap-1.5">
                    <label htmlFor="address" className="text-xs font-bold text-slate-700 uppercase tracking-wide">
                      Shipping Address <span className="text-red-500">*</span>
                    </label>
                    <textarea
                      id="address"
                      rows="3"
                      required
                      placeholder="Enter your complete house number, street address, city, and zip code..."
                      value={address}
                      onChange={(e) => setAddress(e.target.value)}
                      className="w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 text-sm p-3.5 placeholder-gray-400 bg-gray-50/50 transition-all shadow-sm"
                    />
                  </div>

                  {/* Phone Number */}
                  <div className="flex flex-col gap-1.5">
                    <label htmlFor="phone" className="text-xs font-bold text-slate-700 uppercase tracking-wide">
                      Contact Phone <span className="text-red-500">*</span>
                    </label>
                    <input
                      id="phone"
                      type="tel"
                      required
                      placeholder="e.g. +92 300 1234567"
                      value={phone}
                      onChange={(e) => setPhone(e.target.value)}
                      className="w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 text-sm px-4 py-3 placeholder-gray-400 bg-gray-50/50 transition-all shadow-sm"
                    />
                  </div>

                  {/* Payment Method */}
                  <div className="flex flex-col gap-1.5">
                    <label className="text-xs font-bold text-slate-700 uppercase tracking-wide">
                      Payment Method
                    </label>
                    <div className="flex items-center gap-3 p-3.5 bg-green-50 border border-green-200 rounded-xl">
                      <div className="w-5 h-5 rounded-full bg-green-500 text-white flex items-center justify-center text-xs font-bold">✓</div>
                      <div>
                        <p className="text-sm font-bold text-green-900 leading-none">{paymentMethod}</p>
                        <p className="text-[10px] text-green-700/80 mt-1">Pay with cash upon package arrival.</p>
                      </div>
                    </div>
                  </div>
                </motion.form>
              ) : items.length > 0 ? (
                items.map((item) => (
                  <motion.div
                    key={item.uniqueKey}
                    layout
                    className="bg-gray-50/80 rounded-lg p-4 border border-gray-100 hover:border-indigo-100 transition-colors"
                  >
                    <div className="flex gap-4">
                      <img
                        src={item.image}
                        alt={item.name}
                        className="w-24 h-24 rounded-xl object-cover shadow-sm flex-shrink-0"
                      />
                      <div className="flex-1 min-w-0">
                        <p className="text-slate-800 text-[15px] font-semibold truncate">{item.name}</p>
                        <div className="flex flex-wrap gap-1.5 mt-2">
                          {item.tags.map((t) => (
                            <span
                              key={t.label}
                              className="text-[10px] px-2 py-0.5 bg-indigo-50 text-indigo-600 rounded-full font-medium"
                            >
                              {t.label}
                            </span>
                          ))}
                        </div>

                        <div className="flex items-center justify-between mt-4">
                          {/* Qty */}
                          <div className="flex items-center gap-2 bg-white rounded-full border border-gray-200 px-2 py-1">
                            <button 
                              onClick={() => handleUpdateQty(item.uniqueKey, item.qty, false)}
                              className="w-7 h-7 rounded-full flex items-center justify-center text-slate-600 hover:bg-indigo-50 hover:text-indigo-600 transition-colors"
                            >
                              <Minus size={14} />
                            </button>
                            <span className="w-6 text-center text-sm font-semibold text-slate-800">{item.qty}</span>
                            <button 
                              onClick={() => handleUpdateQty(item.uniqueKey, item.qty, true)}
                              className="w-7 h-7 rounded-full flex items-center justify-center text-slate-600 hover:bg-indigo-50 hover:text-indigo-600 transition-colors"
                            >
                              <Plus size={14} />
                            </button>
                          </div>

                          <div className="flex items-center gap-3">
                            <span className="text-indigo-600 font-bold text-base">
                              ${(item.price * item.qty).toFixed(2)}
                            </span>
                            <button 
                              onClick={() => handleRemoveItem(item.uniqueKey)}
                              className="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:bg-red-50 hover:text-red-500 transition-colors"
                            >
                              <Trash2 size={15} />
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </motion.div>
                ))
              ) : (
                <div className="h-full flex flex-col items-center justify-center text-center py-20">
                  <div className="w-20 h-20 bg-indigo-50 rounded-full flex items-center justify-center text-indigo-500 mb-6">
                    <ShoppingBag size={40} />
                  </div>
                  <h3 className="text-xl font-bold text-slate-700">Your Cart is Empty</h3>
                  <p className="text-slate-400 text-sm mt-1 max-w-[260px] mx-auto">
                    Add custom jerseys or gear from our library to get started!
                  </p>
                  <button
                    onClick={() => {
                      onClose()
                      router.visit('/products')
                    }}
                    className="mt-6 px-6 py-2.5 bg-indigo-600 text-white rounded-full text-sm font-semibold shadow-lg hover:bg-indigo-700 transition-all"
                  >
                    Add Items
                  </button>
                </div>
              )}
            </div>

            {/* Order Summary */}
            {items.length > 0 && (
              <div className="px-6 py-5 border-t border-gray-100 bg-white">
                
                {/* Dealer Exclusive Badge */}
                {appliedCoupon && isDealer && (
                  <div className="bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold px-3 py-2 rounded-xl mb-3 flex items-center gap-1.5 shadow-sm">
                    <span>🏷️ Dealer Exclusive Discount Applied</span>
                  </div>
                )}

                {/* Coupon Code Section */}
                {!showCheckoutForm && (
                  <div className="mb-4 pt-1 pb-3 border-b border-gray-100">
                    {appliedCoupon ? (
                      <div className="flex items-center justify-between bg-emerald-50 border border-emerald-200 rounded-xl p-3">
                        <div className="flex items-center gap-2">
                          <span className="text-emerald-600 font-bold text-xs bg-emerald-100 px-2 py-0.5 rounded uppercase tracking-wider">
                            {appliedCoupon.code}
                          </span>
                          <span className="text-xs text-emerald-800 font-semibold">
                            Discount Applied (-${appliedCoupon.discount.toFixed(2)})
                          </span>
                        </div>
                        <button 
                          type="button" 
                          onClick={handleRemoveCoupon}
                          className="text-xs text-emerald-500 hover:text-emerald-700 font-bold hover:bg-emerald-100 w-6 h-6 rounded-full flex items-center justify-center transition-colors"
                        >
                          ✕
                        </button>
                      </div>
                    ) : (
                      <form onSubmit={handleApplyCoupon} className="flex gap-2">
                        <input
                          type="text"
                          placeholder="ENTER PROMO CODE"
                          value={couponCode}
                          onChange={(e) => setCouponCode(e.target.value.toUpperCase())}
                          className="flex-1 rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 text-xs px-3.5 py-2.5 uppercase font-semibold bg-gray-50/50"
                        />
                        <button
                          type="submit"
                          disabled={isApplying || !couponCode.trim()}
                          className="bg-indigo-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl hover:bg-indigo-700 transition-colors disabled:opacity-50 shadow-sm"
                        >
                          {isApplying ? 'Applying...' : 'Apply'}
                        </button>
                      </form>
                    )}
                    {couponError && <p className="text-red-500 text-[10px] font-bold mt-1.5 px-1">{couponError}</p>}
                  </div>
                )}

                {!showCheckoutForm && (
                  <>
                    <h3 className="text-lg text-slate-800 mb-4 font-semibold">Order Summary</h3>
                    <div className="space-y-3 text-sm">
                      <div className="flex justify-between text-slate-500">
                        <span>Subtotal</span>
                        <span className="font-semibold text-slate-700">${subtotal.toFixed(2)}</span>
                      </div>
                      
                      {appliedCoupon && (
                        <div className="flex justify-between text-emerald-600 font-semibold">
                          <span>Coupon ({appliedCoupon.code})</span>
                          <span>-${appliedCoupon.discount.toFixed(2)}</span>
                        </div>
                      )}

                      <div className="flex justify-between text-slate-500">
                        <span>Shipping</span>
                        <span className="font-semibold text-slate-700">
                          {shipping === 0 ? 'FREE' : `$${shipping.toFixed(2)}`}
                        </span>
                      </div>
                      <div className="flex justify-between text-slate-500">
                        <span>Tax (8%)</span>
                        <span className="font-semibold text-slate-700">${tax.toFixed(2)}</span>
                      </div>
                      <div className="flex justify-between text-base text-slate-800 pt-3 border-t border-gray-100">
                        <span>Total</span>
                        <span className="text-indigo-600 font-bold text-lg">${total.toFixed(2)}</span>
                      </div>
                    </div>
                  </>
                )}

                <div className="mt-5 flex flex-col gap-3">
                  {showCheckoutForm ? (
                    <>
                      <button 
                        onClick={handlePlaceOrder}
                        disabled={isCheckingOut}
                        className={`${BTN.primary} w-full !py-4 rounded-lg text-[15px] flex items-center justify-center gap-2 ${isCheckingOut ? 'opacity-70 cursor-not-allowed' : ''}`}
                      >
                        {isCheckingOut ? 'Placing Order...' : `Confirm & Place Order ($${total.toFixed(2)})`}
                        {!isCheckingOut && <ArrowRight size={18} />}
                      </button>
                      <button
                        onClick={() => setShowCheckoutForm(false)}
                        className="w-full py-4 rounded-lg text-[15px] text-slate-600 bg-gray-50 border border-gray-200 hover:bg-gray-100 transition-colors flex items-center justify-center gap-2"
                      >
                        Back to Cart
                      </button>
                    </>
                  ) : (
                    <>
                      <button 
                        onClick={handleCheckout}
                        disabled={isCheckingOut}
                        className={`${BTN.primary} w-full !py-4 rounded-lg text-[15px] flex items-center justify-center gap-2 ${isCheckingOut ? 'opacity-70 cursor-not-allowed' : ''}`}
                      >
                        {isCheckingOut ? 'Processing...' : 'Proceed to Checkout'}
                        {!isCheckingOut && <ArrowRight size={18} />}
                      </button>
                      <button
                        onClick={onClose}
                        className="w-full py-4 rounded-lg text-[15px] text-slate-600 bg-gray-50 border border-gray-200 hover:bg-gray-100 transition-colors flex items-center justify-center gap-2"
                      >
                        <ShoppingBag size={18} />
                        Continue Shopping
                      </button>
                    </>
                  )}
                </div>
              </div>
            )}
          </motion.aside>
        </>
      )}
    </AnimatePresence>
  )
}
