/**
 * Polling Manager with Exponential Backoff and Circuit Breaker
 * 
 * Features:
 * - Exponential backoff on failures
 * - Max consecutive failure limit
 * - Automatic recovery when server comes back
 * - Prevents overwhelming the server
 */

interface PollingConfig {
  baseInterval: number; // Base polling interval in ms (e.g., 4000)
  maxInterval?: number; // Maximum interval to back off to (default: 60000 = 1 minute)
  maxConsecutiveFailures?: number; // Stop polling after this many failures (default: 10)
  backoffMultiplier?: number; // Multiplier for exponential backoff (default: 2)
  onStateChange?: (state: PollingState) => void; // Callback when state changes
}

export interface PollingState {
  isActive: boolean;
  consecutiveFailures: number;
  currentInterval: number;
  isStopped: boolean; // True if stopped due to max failures
}

export class PollingManager {
  private intervalId: number | null = null;
  private config: Required<PollingConfig>;
  private state: PollingState = {
    isActive: false,
    consecutiveFailures: 0,
    currentInterval: 0,
    isStopped: false,
  };
  private pollFunction: () => Promise<boolean>; // Returns true on success, false on failure
  private isPolling = false; // Prevent concurrent polls

  constructor(pollFunction: () => Promise<boolean>, config: PollingConfig) {
    this.pollFunction = pollFunction;
    this.config = {
      baseInterval: config.baseInterval,
      maxInterval: config.maxInterval ?? 60000, // Default 1 minute max
      maxConsecutiveFailures: config.maxConsecutiveFailures ?? 10,
      backoffMultiplier: config.backoffMultiplier ?? 2,
      onStateChange: config.onStateChange ?? (() => {}),
    };
    this.state.currentInterval = this.config.baseInterval;
  }

  /**
   * Start polling
   */
  start() {
    if (this.state.isActive) return;

    this.state.isActive = true;
    this.state.isStopped = false;
    this.state.consecutiveFailures = 0;
    this.state.currentInterval = this.config.baseInterval;
    this.notifyStateChange();

    // Immediate first poll
    this.executePoll();

    // Schedule subsequent polls
    this.scheduleNextPoll();
  }

  /**
   * Stop polling
   */
  stop() {
    this.state.isActive = false;
    this.clearScheduledPoll();
    this.notifyStateChange();
  }

  /**
   * Reset to initial state (useful for manual retry after max failures)
   */
  reset() {
    this.stop();
    this.state.consecutiveFailures = 0;
    this.state.currentInterval = this.config.baseInterval;
    this.state.isStopped = false;
    this.notifyStateChange();
  }

  /**
   * Get current state
   */
  getState(): Readonly<PollingState> {
    return { ...this.state };
  }

  /**
   * Execute a single poll
   */
  private async executePoll() {
    // Prevent concurrent polls
    if (this.isPolling || !this.state.isActive) {
      return;
    }

    this.isPolling = true;

    try {
      const success = await this.pollFunction();

      // Reset flag BEFORE scheduling next poll to prevent race conditions
      this.isPolling = false;

      if (success) {
        // Success - reset backoff
        this.onSuccess();
      } else {
        // Failure - apply backoff
        this.onFailure();
      }
    } catch (error) {
      this.isPolling = false;
      this.onFailure();
    }
  }

  /**
   * Handle successful poll
   */
  private onSuccess() {
    // Reset failure count and interval on success
    this.state.consecutiveFailures = 0;
    this.state.currentInterval = this.config.baseInterval;
    this.notifyStateChange();

    // Schedule next poll at base interval
    this.scheduleNextPoll();
  }

  /**
   * Handle failed poll with exponential backoff
   */
  private onFailure() {
    this.state.consecutiveFailures++;

    // Check if we've exceeded max failures
    if (this.state.consecutiveFailures >= this.config.maxConsecutiveFailures) {
      this.state.isStopped = true;
      this.stop();
      return;
    }

    // Apply exponential backoff
    const backoffInterval = Math.min(
      this.config.baseInterval * Math.pow(this.config.backoffMultiplier, this.state.consecutiveFailures - 1),
      this.config.maxInterval
    );

    this.state.currentInterval = backoffInterval;
    this.notifyStateChange();

    // Schedule next poll with backoff interval
    this.scheduleNextPoll();
  }

  /**
   * Schedule the next poll
   */
  private scheduleNextPoll() {
    // Clear any existing scheduled poll first
    this.clearScheduledPoll();

    if (!this.state.isActive) return;

    // Only schedule if not currently polling and no timeout is pending
    if (this.isPolling || this.intervalId !== null) {
      return;
    }

    this.intervalId = window.setTimeout(() => {
      this.intervalId = null; // Clear the ID before executing
      this.executePoll();
    }, this.state.currentInterval);
  }

  /**
   * Clear scheduled poll
   */
  private clearScheduledPoll() {
    if (this.intervalId !== null) {
      clearTimeout(this.intervalId);
      this.intervalId = null;
    }
  }

  /**
   * Notify state change
   */
  private notifyStateChange() {
    this.config.onStateChange(this.getState());
  }
}

/**
 * Helper function to create a simple polling manager
 */
export function createPollingManager(
  pollFunction: () => Promise<boolean>,
  config: PollingConfig
): PollingManager {
  return new PollingManager(pollFunction, config);
}
