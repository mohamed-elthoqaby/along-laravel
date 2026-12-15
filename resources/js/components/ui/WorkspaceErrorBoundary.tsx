import React from "react";

interface Props {
  children: React.ReactNode;
  onReset?: () => void;
}

interface State {
  hasError: boolean;
  message: string;
}

export class WorkspaceErrorBoundary extends React.Component<Props, State> {
  constructor(props: Props) {
    super(props);
    this.state = { hasError: false, message: "" };
  }

  static getDerivedStateFromError(error: Error): State {
    return {
      hasError: true,
      message: error?.message || "Something went wrong rendering this panel.",
    };
  }

  componentDidCatch(error: Error) {
    console.error("[Along WorkspaceErrorBoundary]", error);
  }

  render() {
    if (this.state.hasError) {
      return (
        <div className="flex h-full flex-col items-center justify-center gap-3 p-6 text-center">
          <p className="text-sm font-bold text-[#DC2626]">
            Could not load this panel
          </p>
          <p className="max-w-xs text-xs text-[#5E6878]">{this.state.message}</p>
          <button
            type="button"
            onClick={() => {
              this.setState({ hasError: false, message: "" });
              this.props.onReset?.();
            }}
            className="along-btn-primary px-4 py-2 text-xs"
          >
            Back to Explore
          </button>
        </div>
      );
    }

    return this.props.children;
  }
}
