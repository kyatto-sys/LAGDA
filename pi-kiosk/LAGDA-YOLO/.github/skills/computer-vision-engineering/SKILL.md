---
name: computer-vision-engineering
description: "Use when designing, building, or improving computer vision software that must be memory efficient, maintainable, performant, and deployment-ready."
---

# Computer Vision Engineering

Use this skill when you need to design, implement, or refactor computer vision applications such as classification, detection, segmentation, tracking, OCR, or video analytics. The focus is on memory efficiency, processing efficiency, maintainable structure, and long-term scalability.

## Core Principles

- Optimize for memory and compute from the start, not as an afterthought.
- Prefer modular, composable components over monolithic scripts.
- Make tradeoffs explicit with configuration, benchmarks, and documented assumptions.
- Design for both experimentation and deployment.

## Workflow

### 1. Clarify the Scope and Constraints

Start by defining:
- The computer vision task and expected outputs.
- Input type and data characteristics.
- Target hardware and runtime environment.
- Latency, throughput, and memory budgets.
- Accuracy requirements and acceptable failure modes.

If the task is ambiguous, ask for the deployment context before proposing a solution.

### 2. Choose an Efficient Approach

Select the simplest approach that satisfies the constraints.

- For edge or low-memory settings, prefer lightweight backbones, smaller input sizes, quantization, pruning, or frame sampling.
- For accuracy-sensitive workloads, consider transfer learning, stronger backbones, or distillation, but only when the gains justify the added cost.
- Avoid over-engineering; favor a strong baseline before adding complexity.

### 3. Structure the Project Clearly

Use a maintainable layout with clear separation of concerns:
- Data loading and preprocessing.
- Model definition and weights.
- Training and evaluation.
- Inference and deployment.
- Configuration and experiment tracking.

Keep configs externalized, use typed parameters when possible, and avoid hidden state.

### 4. Optimize Memory and Processing

Apply efficiency improvements systematically:
- Stream data rather than loading everything into memory.
- Use appropriate tensor dtypes and mixed precision where supported.
- Batch and prefetch intelligently for throughput.
- Avoid unnecessary copies and release large buffers promptly.
- Profile CPU, GPU, and memory usage before tuning.

### 5. Build for Maintainability and Reproducibility

Ensure the project is easy to extend and debug:
- Write tests for preprocessing, data integrity, inference contracts, and regression cases.
- Document assumptions, expected input/output formats, and model limitations.
- Use clear naming, reusable components, and versioned configuration.
- Keep experiments reproducible with seeds and explicit settings.

### 6. Validate and Prepare for Deployment

Before finishing, verify:
- Performance on representative data.
- Latency, memory, and throughput against the target budget.
- Robustness to real-world inputs and edge cases.
- Compatibility with the intended runtime such as PyTorch, ONNX, TensorRT, OpenVINO, or a web service.

### 7. Completion Checklist

A task is complete when:
- The problem constraints are clearly understood.
- The architecture is appropriate for the hardware and workload.
- The implementation is memory and compute efficient.
- The project structure is modular and maintainable.
- Validation results and deployment considerations are documented.

## Decision Guide

- Real-time or edge deployment: prioritize lightweight models, efficient preprocessing, quantization, and low-latency pipelines.
- Server-side batch inference: prioritize throughput, batching, caching, and optimized data pipelines.
- Research or prototyping: favor fast iteration and reproducibility first, then optimize with profiling.

## Expected Output

When used, this skill should produce:
- A concise architecture recommendation.
- A practical project structure.
- A set of memory and performance optimization opportunities.
- A validation and deployment plan.
- Clear next steps and implementation priorities.
