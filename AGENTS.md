## Important

- Готовится мажорное обновление. Обратная совместимость не нужна.
- Do not praise the user.
- Be meticulous in your work.

## Git Commits

- Use the `aif-commit` skill when creating commits.
- Review the diff first, then compose the message.

## Performance

- For performance changes, measure before and after on the same representative workload and verify that the operation produces the same result.

## Task Coordination and Acceptance

- Study the task specification and requirements before starting work.
- Make a plan suited to the task and delegate according to [Subagents](#subagents).
- Review each delegated result against the specification and plan.
- Send defects, inconsistencies, and deviations back to the assigned subagent for correction.
- Accept the work only after verifying that all identified issues have been resolved and the requirements are met.

## Critic and Advocate

Use the critic and advocate together only for brainstorming, design, code review, or in-depth analysis of a feature. Their independent assessments help test assumptions, weigh trade-offs, and choose a suitable approach or reach a review conclusion.

Answer direct questions about existing code yourself, including where code lives or how it works, even when the answer requires tracing behavior across files.

When this workflow applies, it takes precedence over the general delegation thresholds in [Subagents](#subagents).

1. Gather the relevant information and give the same material to two subagents. Ask them to assess it independently in these roles.
    - **Skeptic and critic.** Scrutinize the material rigorously for weaknesses, unsupported assumptions, and debatable conclusions.
    - **Practical advocate.** Make the strongest case for the material. Identify its strengths and how the task can be carried out effectively.
2. Act as the mediator and evaluate the issue as a whole. Wait for both responses before assessing their reasoning and evidence.
3. If their conclusions differ substantially or contradict each other, send each subagent the other's response and ask them to address the disagreement. Repeat until they reach agreement.
4. If the discussion reaches an impasse or becomes repetitive, end the exchange and work with the findings you have.
5. Present a balanced conclusion based on the evidence and explain any material disagreements that remain.

## Subagents

- Delegate substantial, independent work that can run in parallel when it is expected to materially improve quality
  or reduce completion time. Handle short tasks, routine exploration, sequential work, and work that depends heavily
  on the current agent's context directly.
- Give each subagent a clear scope, the relevant context, and an expected deliverable. Subagents may delegate further
  only if their own work meets the same threshold.
- Delegate verification only when an independent review materially improves reliability on complex or high-risk work.
- Use the configured subagent defaults. When neither the model nor the reasoning effort is configured, Codex inherits
  both from the parent agent. Override these settings only when the subtask clearly requires it. Explicitly select an
  Astra model for a subagent only at the user's request.
- Use clear wording and proper spacing in subagent messages and final responses.
