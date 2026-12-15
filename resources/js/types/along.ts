export interface AuthUser {
  id: number;
  fullName: string;
  name: string;
  email: string;
  phone: string | null;
  role: 'PASSENGER' | 'DRIVER' | 'ADMIN';
  kycStatus: 'UNVERIFIED' | 'PENDING' | 'VERIFIED';
  isBanned: boolean;
  averageRating: number | null;
  hasVehicle: boolean;
}

export interface Vehicle {
  id: number;
  owner_id: number;
  make: string;
  model: string;
  year: number;
  color: string;
  plate_number: string;
  max_seats: number;
  trunk_capacity_units: number;
  trunk_description?: string | null;
}

export interface RideDriver {
  id: number;
  full_name: string;
  email?: string;
  phone?: string | null;
  kyc_status: 'UNVERIFIED' | 'PENDING' | 'VERIFIED';
  average_rating: number | null;
  bio?: string | null;
}

export interface Ride {
  id: number;
  driver_id: number;
  vehicle_id: number;
  origin_name: string;
  origin_lat: number;
  origin_lng: number;
  destination_name: string;
  destination_lat: number;
  destination_lng: number;
  departure_time: string;
  total_seats: number;
  available_seats: number;
  price_per_seat: number;
  instant_booking: boolean;
  amenities: string[] | null;
  status: 'OPEN' | 'COMPLETED' | 'CANCELLED';
  driver_lat: number | null;
  driver_lng: number | null;
  driver_heading: number | null;
  live_location_sharing_enabled: boolean;
  driver_location_updated_at: string | null;
  distance_km?: number;
  standby_count?: number;
  driver?: RideDriver;
  vehicle?: Vehicle;
  bookings?: Booking[];
  standby_requests?: StandbyRequest[];
}

export interface Booking {
  id: number;
  ride_id: number;
  passenger_id: number;
  seats_booked: number;
  luggage_size: 'NONE' | 'SMALL' | 'MEDIUM' | 'LARGE';
  status:
    | 'PENDING'
    | 'COUNTER_OFFERED'
    | 'CONFIRMED'
    | 'REJECTED'
    | 'CANCELLED_BY_PASSENGER'
    | 'CANCELLED_BY_DRIVER';
  offered_price: number | null;
  counter_offer_price: number | null;
  agreed_price: number | null;
  pickup_name: string | null;
  pickup_lat: number | null;
  pickup_lng: number | null;
  pickup_stage:
    | 'WAITING'
    | 'EN_ROUTE'
    | 'ARRIVED'
    | 'PASSENGER_COMING'
    | 'BOARDED'
    | 'COMPLETED';
  arrived_at: string | null;
  passenger_coming_at: string | null;
  cancelled_at: string | null;
  ride?: Ride;
  passenger?: {
    id: number;
    full_name: string;
    phone?: string | null;
    average_rating?: number | null;
    kyc_status?: string;
  };
}

export interface StandbyRequest {
  id: number;
  ride_id: number;
  passenger_id: number;
  seats_requested: number;
  status: 'WAITING' | 'OFFERED' | 'CLAIMED' | 'CANCELLED';
  ride?: Ride;
  passenger?: { id: number; full_name: string };
}

export interface ChatMessage {
  id: number;
  room_id: number;
  sender_id: number | null;
  content: string;
  read_at: string | null;
  created_at: string;
  sender?: { id: number; full_name: string } | null;
}

export interface ChatRoom {
  id: number;
  ride_id: number;
  driver_id: number;
  passenger_id: number;
  unread_count?: number;
  ride?: {
    id: number;
    origin_name: string;
    destination_name: string;
    departure_time: string;
    status: string;
  };
  driver?: { id: number; full_name: string; kyc_status?: string };
  passenger?: { id: number; full_name: string; kyc_status?: string };
  messages?: ChatMessage[];
}

export interface SharedPageProps {
  auth: {
    user: AuthUser | null;
  };
  unreadChatCount: number;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
  [key: string]: unknown;
}
