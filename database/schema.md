# MongoDB Collections Schema

Database: `swiftly`

## users
```js
{
  _id: ObjectId,
  name: String,
  email: String,         // unique, indexed
  phone: String,         // unique, indexed
  passwordHash: String,
  role: "user" | "driver" | "admin",
  avatar: String,        // URL
  emergencyContacts: [{ name, phone }],
  savedAddresses: [{ label, address, lat, lng }],
  status: "active" | "blocked",
  createdAt: ISODate,
  updatedAt: ISODate
}
```
Indexes: `{email:1}` unique, `{phone:1}` unique

## drivers
```js
{
  _id: ObjectId,
  userId: ObjectId,      // ref users
  cnic: String,
  licenseNo: String,
  licenseExpiry: ISODate,
  documents: [{ type, url, verified }],
  vehicleId: ObjectId,   // ref vehicles
  approval: "pending" | "approved" | "rejected" | "suspended",
  online: Boolean,
  rating: Number,        // 0-5
  totalRides: Number,
  totalEarnings: Number,
  currentLocation: { lat, lng, updatedAt },
  createdAt: ISODate
}
```

## vehicles
```js
{
  _id: ObjectId,
  driverId: ObjectId,
  type: "bike"|"car"|"premium"|"suv",
  make: String, model: String, year: Number,
  plate: String,
  color: String,
  capacity: Number
}
```

## rides
```js
{
  _id: ObjectId,
  userId: ObjectId,
  driverId: ObjectId | null,
  rideType: String,
  pickup:  { address, lat, lng },
  dropoff: { address, lat, lng },
  distanceKm: Number,
  durationMin: Number,
  fare: Number,
  status: "requested"|"accepted"|"ongoing"|"completed"|"cancelled",
  paymentMethod: "cash"|"card"|"wallet",
  paymentStatus: "pending"|"paid"|"refunded",
  couponCode: String | null,
  createdAt: ISODate,
  acceptedAt, startedAt, completedAt, cancelledAt
}
```

## wallets
```js
{ _id, userId, balance: Number, currency: "USD", updatedAt }
```

## transactions
```js
{ _id, userId, type: "topup"|"ride"|"refund"|"withdrawal",
  amount: Number, status, meta: {}, createdAt }
```

## reviews
```js
{ _id, rideId, userId, driverId, rating: Number, comment: String, createdAt }
```

## coupons
```js
{ _id, code: String, type: "percent"|"flat", value: Number,
  maxDiscount: Number, expiresAt: ISODate, active: Boolean }
```

## chats
```js
{ _id, rideId, messages: [{ from, text, at }] }
```

## notifications
```js
{ _id, userId, title, body, read: Boolean, createdAt }
```

## admin_logs
```js
{ _id, adminId, action: String, target: {}, at: ISODate }
```
