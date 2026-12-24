"use client"

import * as React from "react"
import { cn } from "cn"
import { Progress as ProgressPrimitive } from "radix-ui"

function Progress({
  className,
  value,
  indicatorProps,
  ...props
}: React.ComponentProps<typeof ProgressPrimitive.Root> & {
  /** Color and transition of the bar. */
  indicatorProps?: React.ComponentProps<typeof ProgressPrimitive.Indicator>
}) {
  return (
    <ProgressPrimitive.Root
      data-slot="progress"
      value={value}
      className={cn(
        "relative h-2 w-full overflow-hidden rounded-full bg-primary/20",
        className
      )}
      {...props}
    >
      <ProgressPrimitive.Indicator
        data-slot="progress-indicator"
        {...indicatorProps}
        className={cn(
          "h-full w-full flex-1 bg-primary transition-all",
          indicatorProps?.className
        )}
        style={{
          transform: `translateX(-${100 - (value || 0)}%)`,
          ...indicatorProps?.style,
        }}
      />
    </ProgressPrimitive.Root>
  )
}

export { Progress }
